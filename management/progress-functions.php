<?php
declare(strict_types=1);
require_once __DIR__.'/report-functions.php';
function evaluationProgress(array $summary,array $exams,array $rules):array{
 $required=[];foreach(componentWeights($rules) as $key=>$weight)if($weight>0)$required[]=$key;$missingExams=[];
 foreach($required as $type){$found=false;foreach($exams as $e)if($e['exam_type']===$type||($type==='final'&&$e['exam_type']==='resit'))$found=true;if(!$found)$missingExams[]=$type;}
 $outcomePending=0;foreach($exams as $e)if((int)$e['approved']>0&&((int)$e['questions']===0||(int)$e['mapped']<(int)$e['questions']))$outcomePending++;
 $state=$summary['enrolled']===0?'empty':(($summary['enrolled']===$summary['exempt'])?'exempt':($summary['missing']>0?'pending':($outcomePending?'outcomes':'complete')));
 return ['state'=>$state,'missing_exams'=>$missingExams,'outcome_pending'=>$outcomePending];
}
function progressExams(mysqli $db,int $offering):array{
 return testQuery($db,"SELECT e.id,e.exam_type,e.format,e.status,
 (SELECT COUNT(DISTINCT r.student_id) FROM exam_results r JOIN enrollments en ON en.student_id=r.student_id AND en.offering_id=e.offering_id JOIN result_totals rt ON rt.id=r.id WHERE r.exam_id=e.id AND r.status='approved') approved,
 (SELECT COUNT(*) FROM exam_results r JOIN enrollments en ON en.student_id=r.student_id AND en.offering_id=e.offering_id WHERE r.exam_id=e.id AND r.status<>'approved') unpublished,
 CASE WHEN e.format='test' THEN COALESCE((SELECT question_count FROM test_exam_settings s WHERE s.exam_id=e.id),0) ELSE (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id=e.id) END questions,
 (SELECT COUNT(DISTINCT q.question_number) FROM question_outcome_links q WHERE q.exam_id=e.id) mapped,
 (SELECT COUNT(*) FROM test_analyses a WHERE a.exam_id=e.id) analyses,
 (SELECT COUNT(*) FROM test_analysis_rows ar JOIN test_analyses a ON a.id=ar.analysis_id WHERE a.exam_id=e.id AND a.id=(SELECT MAX(a2.id) FROM test_analyses a2 WHERE a2.exam_id=e.id) AND ar.match_status NOT IN ('exact','manual')) matching_pending
 FROM exams e WHERE e.offering_id=? ORDER BY FIELD(e.exam_type,'midterm','final','resit','project','homework','practical','quiz'),e.id",[$offering])->get_result()->fetch_all(MYSQLI_ASSOC);
}
