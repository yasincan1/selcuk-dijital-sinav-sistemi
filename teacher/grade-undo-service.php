<?php
declare(strict_types=1);

function gradeUndoRows(array $rows, string $valueKey): array
{
    $values = [];
    foreach ($rows as $key => $row) {
        if (is_array($row)) {
            $id = (int)($row['question_id'] ?? 0);
            $value = $row[$valueKey] ?? null;
        } else {
            $id = (int)$key;
            $value = $row;
        }
        if ($id < 1 || $value === null) throw new DomainException('Denetim kaydındaki soru verisi geçersiz.');
        $values[$id] = $valueKey === 'points' ? number_format((float)$value, 2, '.', '') : (string)$value;
    }
    ksort($values, SORT_NUMERIC);
    return $values;
}

function gradeUndoSnapshot(mysqli $db, array $result): array
{
    $rid = (int)$result['id'];
    return [
        'result_id' => $rid,
        'student_id' => (int)$result['student_id'],
        'scores' => gradeUndoRows(testQuery($db, 'SELECT question_id,points FROM question_scores WHERE result_id=?', [$rid])->get_result()->fetch_all(MYSQLI_ASSOC), 'points'),
        'answers' => gradeUndoRows(testQuery($db, 'SELECT question_id,answer FROM structured_answers WHERE result_id=?', [$rid])->get_result()->fetch_all(MYSQLI_ASSOC), 'answer'),
        'total_only_points' => $result['total_only_points'] === null ? null : number_format((float)$result['total_only_points'], 2, '.', ''),
        'bonus_points' => number_format((float)$result['bonus_points'], 2, '.', ''),
        'bonus_reason' => (string)$result['bonus_reason'],
        'status' => (string)$result['status'],
        'revision' => (int)$result['revision'],
    ];
}

function gradeUndoEmptySnapshot(int $resultId, int $studentId): array
{
    return ['result_id'=>$resultId, 'student_id'=>$studentId, 'scores'=>[], 'answers'=>[],
        'total_only_points'=>null, 'bonus_points'=>'0.00', 'bonus_reason'=>'',
        'status'=>null, 'revision'=>0];
}

function gradeUndoMatches(array $snapshot, array $audit): bool
{
    if (!isset($audit['revision'], $audit['bonus_reason'], $audit['scores'], $audit['answers'])) return false;
    if ((int)($audit['result_id'] ?? 0) !== $snapshot['result_id'] || (int)($audit['student_id'] ?? 0) !== $snapshot['student_id'] || (int)$audit['revision'] !== $snapshot['revision']) return false;
    if (gradeUndoRows($audit['scores'], 'points') !== $snapshot['scores'] || gradeUndoRows($audit['answers'], 'answer') !== $snapshot['answers']) return false;
    $total = $audit['total_only_points'] === null ? null : number_format((float)$audit['total_only_points'], 2, '.', '');
    return $total === $snapshot['total_only_points']
        && number_format((float)$audit['bonus_points'], 2, '.', '') === $snapshot['bonus_points']
        && (string)$audit['bonus_reason'] === $snapshot['bonus_reason']
        && ($audit['status'] ?? null) === $snapshot['status'];
}

function gradeUndoCandidate(mysqli $db, int $examId, array $result): ?array
{
    if ($result['status'] !== 'draft') return null;
    $rid = (int)$result['id'];
    $audit = testQuery($db, "SELECT id,action,before_json,after_json FROM audit_log WHERE entity_type='exam' AND entity_id=? AND action IN ('score_entry','score_correction','score_correction_undo','written_grade_import') AND JSON_VALID(after_json) AND CAST(JSON_UNQUOTE(JSON_EXTRACT(after_json,'$.result_id')) AS UNSIGNED)=? ORDER BY id DESC LIMIT 1", [$examId, $rid])->get_result()->fetch_assoc();
    if (!$audit || !in_array($audit['action'], ['score_entry', 'score_correction', 'written_grade_import'], true)) return null;
    $before = json_decode((string)$audit['before_json'], true);
    $after = json_decode((string)$audit['after_json'], true);
    if (!is_array($before) || !is_array($after) || !array_key_exists('bonus_reason', $before)
        || !array_key_exists('status', $before) || !array_key_exists('revision', $before)) return null;
    if (!gradeUndoMatches(gradeUndoSnapshot($db, $result), $after)) return null;
    return ['id' => (int)$audit['id'], 'action' => $audit['action'], 'before' => $before, 'after' => $after];
}

function gradeUndoApply(mysqli $db, int $examId, array $result, int $auditId, string $reason): void
{
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 1000) throw new DomainException('Geri alma gerekçesi 5–1000 karakter olmalı.');
    $candidate = gradeUndoCandidate($db, $examId, $result);
    if (!$candidate || $candidate['id'] !== $auditId) throw new DomainException('Son not işlemi değişmiş veya geri alınmış. Sayfayı yenile.');
    $before = $candidate['before'];
    $scores = gradeUndoRows($before['scores'] ?? [], 'points');
    $answers = gradeUndoRows($before['answers'] ?? [], 'answer');
    $validQuestions = array_column(testQuery($db, 'SELECT id FROM exam_questions WHERE exam_id=?', [$examId])->get_result()->fetch_all(MYSQLI_ASSOC), null, 'id');
    foreach (array_keys($scores + $answers) as $qid) if (!isset($validQuestions[$qid])) throw new DomainException('Soru yapısı değişti; not geri alınamaz.');
    $rid = (int)$result['id'];
    if ($before['status'] === null) {
        $linked = testQuery($db, 'SELECT result_id FROM published_result_totals WHERE result_id=?', [$rid])->get_result()->fetch_assoc();
        if ($linked || $result['source_row_id'] !== null) throw new DomainException('Bu not başka bir kayda bağlı; ilk giriş geri alınamaz.');
        testQuery($db, 'DELETE FROM question_scores WHERE result_id=?', [$rid]);
        testQuery($db, 'DELETE FROM structured_answers WHERE result_id=?', [$rid]);
        testQuery($db, 'DELETE FROM result_revisions WHERE result_id=?', [$rid]);
        testQuery($db, 'DELETE FROM exam_results WHERE id=? AND status=\'draft\'', [$rid]);
        structuredAudit($db, 'score_correction_undo', $examId, $candidate['after'], ['result_id'=>$rid, 'student_id'=>(int)$result['student_id'], 'removed'=>true], 'İlk not girişi #'.$auditId.' geri alındı: '.$reason);
        return;
    }
    if ($before['status'] !== 'draft') throw new DomainException('Yalnız taslak notun önceki hâli geri yüklenebilir.');
    testQuery($db, 'DELETE FROM question_scores WHERE result_id=?', [$rid]);
    testQuery($db, 'DELETE FROM structured_answers WHERE result_id=?', [$rid]);
    foreach ($scores as $qid => $points) testQuery($db, 'INSERT INTO question_scores(result_id,question_id,exam_id,points) VALUES (?,?,?,?)', [$rid, $qid, $examId, $points]);
    foreach ($answers as $qid => $answer) testQuery($db, 'INSERT INTO structured_answers(result_id,question_id,answer) VALUES (?,?,?)', [$rid, $qid, $answer]);
    testQuery($db, 'UPDATE exam_results SET total_only_points=?,bonus_points=?,bonus_reason=? WHERE id=?', [$before['total_only_points'] ?? null, $before['bonus_points'] ?? 0, $before['bonus_reason'], $rid]);
    testQuery($db, 'UPDATE result_revisions SET revision=revision+1,updated_by=? WHERE result_id=?', [(int)$_SESSION['account_id'], $rid]);
    $restored = testQuery($db, 'SELECT r.*,v.revision FROM exam_results r JOIN result_revisions v ON v.result_id=r.id WHERE r.id=?', [$rid])->get_result()->fetch_assoc();
    structuredAudit($db, 'score_correction_undo', $examId, $candidate['after'], gradeUndoSnapshot($db, $restored), 'Not işlemi #'.$auditId.' geri alındı: '.$reason);
}
