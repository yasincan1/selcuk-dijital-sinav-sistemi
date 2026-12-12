<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/improvement-suggestions.php';
require_once __DIR__.'/improvement-ai-service.php';
require_once __DIR__.'/outcome-statistics.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null)
    || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) { http_response_code(403); exit('Geçersiz istek.'); }
$analysisId = (int)($_GET['analysis'] ?? 0);
$examId = (int)($_GET['exam'] ?? 0);
$query = $analysisId ? 'analysis='.$analysisId : 'exam='.$examId;
try {
    require __DIR__.'/analysis-data.php';
    $report = $assessment['outcome_report'] ?? outcomeStatistics(
        $assessment['snapshot']['outcomes'] ?? [], $assessment['links'] ?? [], $questions, $records,
        (int)($assessment['setting']['threshold_basis'] ?? 6000) / 100
    );
    $suggestions = improvementSuggestions($stats['items'], $report, $assessment['links'] ?? [], count($records));
    $aiDraft=testQuery($db,'SELECT model_name,evidence_json,suggestions_json FROM exam_improvement_ai_drafts WHERE exam_id=? AND analysis_id=?',[$examId,$analysisId])->get_result()->fetch_assoc();
    $suggestions=improvementWithAiDraft($suggestions,$aiDraft);
    $number = (int)($_POST['question_number'] ?? -1);
    $decision = (string)($_POST['decision'] ?? '');
    if (!in_array($decision, ['accepted','accepted_all','edited','custom'], true)) throw new DomainException('Karar geçersiz.');
    if ($decision === 'accepted_all') {
        if (!$suggestions) throw new DomainException('Kabul edilecek öneri bulunmuyor.');
        $db->begin_transaction();
        if (!testQuery($db, 'SELECT id FROM exams WHERE id=? FOR UPDATE', [$examId])->get_result()->fetch_assoc()) throw new DomainException('Sınav bulunamadı.');
        $saved=0;
        foreach ($suggestions as $candidate) {
            $candidateNumber=(int)$candidate['question'];
            $existing=testQuery($db, 'SELECT question_number FROM exam_improvement_reviews WHERE exam_id=? AND question_number=? FOR UPDATE', [$examId,$candidateNumber])->get_result()->fetch_assoc();
            if ($existing) continue;
            $candidateText=(string)$candidate['action'];
            if ($candidateText==='' || mb_strlen($candidateText)>2000) throw new DomainException('Öneri metni kaydedilemedi.');
            testQuery($db, 'INSERT INTO exam_improvement_reviews(exam_id,question_number,decision,suggestion_json,teacher_text,updated_by) VALUES (?,?,?,?,?,?)',
                [$examId,$candidateNumber,'accepted',json_encode($candidate,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$candidateText,(int)$_SESSION['account_id']]);
            $after=testQuery($db, 'SELECT question_number,decision,suggestion_json,teacher_text,updated_by FROM exam_improvement_reviews WHERE exam_id=? AND question_number=?', [$examId,$candidateNumber])->get_result()->fetch_assoc();
            structuredAudit($db,'create_improvement_review',$examId,null,$after,'Öğretmen bekleyen iyileştirme önerilerini toplu kabul etti.');
            $saved++;
        }
        if (!$saved) throw new DomainException('Bekleyen öneri bulunmuyor.');
        $db->commit();
        $_SESSION['improvement_notice']=$saved.' öneri kabul edildi.';
        header('Location: detailed.php?'.$query.'#improvements');
        exit;
    }
    if ($decision === 'custom' && $number !== 0) throw new DomainException('Değerlendirme kaydı geçersiz.');
    $suggestion = null;
    if ($decision !== 'custom') {
        foreach ($suggestions as $candidate) if ($candidate['question'] === $number) { $suggestion = $candidate; break; }
        if ($suggestion === null) throw new DomainException('Öneri artık geçerli değil; raporu yenile.');
    }
    $text = $decision === 'accepted' ? $suggestion['action'] : trim((string)($_POST['teacher_text'] ?? ''));
    if ($text === '' || mb_strlen($text) > 2000) throw new DomainException('Değerlendirme 1–2000 karakter olmalı.');
    $db->begin_transaction();
    if (!testQuery($db, 'SELECT id FROM exams WHERE id=? FOR UPDATE', [$examId])->get_result()->fetch_assoc()) throw new DomainException('Sınav bulunamadı.');
    $before = testQuery($db, 'SELECT question_number,decision,suggestion_json,teacher_text,updated_by FROM exam_improvement_reviews WHERE exam_id=? AND question_number=? FOR UPDATE', [$examId,$number])->get_result()->fetch_assoc();
    if ($decision === 'custom' && $before) throw new DomainException('Genel değerlendirme daha önce kaydedildi.');
    testQuery($db, 'INSERT INTO exam_improvement_reviews(exam_id,question_number,decision,suggestion_json,teacher_text,updated_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE decision=VALUES(decision),suggestion_json=VALUES(suggestion_json),teacher_text=VALUES(teacher_text),updated_by=VALUES(updated_by)',
        [$examId,$number,$decision,$suggestion === null ? null : json_encode($suggestion, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$text,(int)$_SESSION['account_id']]);
    $after = testQuery($db, 'SELECT question_number,decision,suggestion_json,teacher_text,updated_by FROM exam_improvement_reviews WHERE exam_id=? AND question_number=?', [$examId,$number])->get_result()->fetch_assoc();
    structuredAudit($db, $before ? 'update_improvement_review' : 'create_improvement_review', $examId, $before, $after, 'Öğretmen başarı analizindeki iyileştirme değerlendirmesini kaydetti.');
    $db->commit();
    $_SESSION['improvement_notice'] = 'Değerlendirme kaydedildi.';
} catch (Throwable $e) {
    if (isset($db)) try { $db->rollback(); } catch (Throwable $ignored) {}
    $_SESSION['improvement_error'] = $e instanceof DomainException ? $e->getMessage() : 'Değerlendirme kaydedilemedi.';
}
header('Location: detailed.php?'.$query.'#improvements');
exit;
