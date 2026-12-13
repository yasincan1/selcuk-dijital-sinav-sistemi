<?php
declare(strict_types=1);
require_once __DIR__.'/test-functions.php';

function reportOwner(mysqli $db, int $examId, int $actor): bool {
    return testQuery($db,"SELECT e.id FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN user_accounts a ON a.teacher_id=o.teacher_id AND a.role='teacher' WHERE e.id=? AND a.id=?",[$examId,$actor])->get_result()->num_rows===1;
}
function latestReportSubmission(mysqli $db, int $examId): ?array {
    return testQuery($db,'SELECT * FROM exam_report_submissions WHERE exam_id=? ORDER BY version DESC LIMIT 1',[$examId])->get_result()->fetch_assoc() ?: null;
}
function reportSubmissionSnapshot(array $exam, array $stats, array $questions, array $outcomes, array $reviews, int $analysisId): array {
    $questionRows=[];
    foreach($stats['items']??[] as $item)$questionRows[]=['number'=>$item['number'],'max'=>$item['max'],'mean'=>$item['mean'],'success_rate'=>$item['difficulty']===null?null:round($item['difficulty']*100,2)];
    $outcomeRows=[];
    foreach($outcomes['items']??[] as $item)$outcomeRows[]=['code'=>$item['code'],'description'=>$item['description'],'questions'=>$item['questions'],'mean'=>$item['mean'],'reached_rate'=>$item['reached_rate']];
    $evaluation=[];
    foreach($reviews as $review)$evaluation[]=['question_number'=>(int)$review['question_number'],'decision'=>$review['decision'],'text'=>$review['teacher_text']];
    return ['exam_id'=>(int)$exam['id'],'analysis_id'=>$analysisId,'format'=>$exam['format'],'exam_type'=>$exam['exam_type'],'student_count'=>$stats['n'],'mean'=>$stats['mean'],'median'=>$stats['median'],'pass_rate'=>$stats['pass_rate'],'min'=>$stats['min'],'max'=>$stats['max'],'questions'=>$questionRows,'outcomes'=>$outcomeRows,'teacher_evaluation'=>$evaluation];
}
