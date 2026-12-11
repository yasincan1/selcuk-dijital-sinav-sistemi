<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/grade-undo-service.php';

$db = database();
$examId = (int)($_GET['exam'] ?? 0);
$studentId = (int)($_POST['student_id'] ?? 0);
$return = 'grading.php?embed=1&exam='.$examId.'&student='.$studentId.'&inline=1#student-editor';
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) throw new DomainException('Geçersiz istek.');
    $db->begin_transaction();
    $exam = structuredExam($db, $examId, true);
    writableExam($exam);
    if ($exam['status'] === 'published') throw new DomainException('Yayımlanmış sınav notu geri alınamaz.');
    $result = testQuery($db, 'SELECT r.*,COALESCE(v.revision,0) revision FROM exam_results r LEFT JOIN result_revisions v ON v.result_id=r.id WHERE r.exam_id=? AND r.student_id=? AND r.offering_id=? FOR UPDATE', [$examId, $studentId, $exam['offering_id']])->get_result()->fetch_assoc();
    if (!$result || $result['status'] !== 'draft') throw new DomainException('Geri alınabilecek taslak not bulunamadı.');
    if ((int)$result['revision'] !== (int)($_POST['revision'] ?? -1)) throw new DomainException('Not değişti. Sayfayı yenileyip tekrar kontrol et.');
    gradeUndoApply($db, $examId, $result, (int)($_POST['audit_id'] ?? 0), trim((string)($_POST['reason'] ?? '')));
    $db->commit();
    $_SESSION['grade_undo_ok'] = true;
} catch (Throwable $e) {
    try { $db->rollback(); } catch (Throwable $ignored) {}
    $_SESSION['grade_undo_error'] = $e instanceof DomainException ? $e->getMessage() : 'Not geri alınamadı; mevcut kayıt korundu.';
    if (!($e instanceof DomainException)) appErrorLog($e->getMessage());
}
header('Location: '.$return);
exit;
