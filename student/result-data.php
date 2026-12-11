<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/teacher/test-functions.php';
require_once dirname(__DIR__).'/teacher/outcome-statistics.php';
function studentResult(mysqli $db,int $student,int $result):?array {
 $r=testQuery($db,"SELECT r.id,r.exam_id,r.student_id,e.format,e.exam_type,c.code,c.name,t.academic_year,t.semester,rt.total_points,p.source_analysis_id,p.source_row_id FROM exam_results r JOIN exams e ON e.id=r.exam_id JOIN course_offerings o ON o.id=e.offering_id JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id JOIN result_totals rt ON rt.id=r.id LEFT JOIN published_result_totals p ON p.result_id=r.id WHERE r.id=? AND r.student_id=? AND r.status='approved' AND EXISTS(SELECT 1 FROM enrollments en WHERE en.offering_id=r.offering_id AND en.student_id=r.student_id)",[$result,$student])->get_result()->fetch_assoc();
 if(!$r)return null;$questions=[];$points=[];$notice=null;
 if($r['format']==='test'){
  $a=$r['source_analysis_id']?testQuery($db,'SELECT * FROM test_analyses WHERE id=? AND exam_id=?',[$r['source_analysis_id'],$r['exam_id']])->get_result()->fetch_assoc():null;
  $row=$a?testQuery($db,"SELECT * FROM test_analysis_rows WHERE id=? AND analysis_id=? AND matched_student_id=? AND match_status IN ('exact','manual')",[$r['source_row_id'],$a['id'],$student])->get_result()->fetch_assoc():null;
  if($row){$key=analysisRowKey($a,$row);if($key){$answers=json_decode($row['answers_json'],true,512,JSON_THROW_ON_ERROR);$cancelled=json_decode($a['cancelled_json'],true,512,JSON_THROW_ON_ERROR);$scored=testScore($answers,$key,$cancelled,$a['cancellation_policy']);$points=$scored['points'];$n=count($key);$den=$a['cancellation_policy']==='rescale'?$n-count($cancelled):$n;foreach($key as $i=>$k){$cancel=in_array($i+1,$cancelled,true);$answer=$answers[$i]??'';$questions[]=['number'=>$i+1,'max'=>$cancel&&$a['cancellation_policy']==='rescale'?0:100/$den,'cancelled'=>$cancel,'prompt'=>'','kind'=>'test','key'=>$k,'answer'=>$answer,'points'=>$points[$i],'state'=>$cancel?'İptal':($answer===''||$answer==='-'?'Boş':($points[$i]>0?'Doğru':'Yanlış / geçersiz'))];}$notice='Sıra, ana soru düzenidir; kitapçık sırası farklı olabilir. Yayınlanan notun bağlı olduğu analiz kopyası kullanılır.';}}
 }else{
  $qs=testQuery($db,"SELECT q.question_number,q.max_points,d.question_type,d.prompt,d.correct_answer,s.points,a.answer FROM exam_questions q LEFT JOIN question_details d ON d.question_id=q.id LEFT JOIN question_scores s ON s.question_id=q.id AND s.result_id=? LEFT JOIN structured_answers a ON a.question_id=q.id AND a.result_id=? WHERE q.exam_id=? ORDER BY q.question_number",[$result,$result,$r['exam_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
  $complete=$qs&&count(array_filter($qs,fn($q)=>$q['points']!==null))===count($qs);
  if($complete)foreach($qs as $q){$points[]=(float)$q['points'];$questions[]=['number'=>(int)$q['question_number'],'max'=>(float)$q['max_points'],'cancelled'=>false,'prompt'=>$q['prompt']??'','kind'=>$q['question_type']??'written','key'=>$q['correct_answer'],'answer'=>$q['answer'],'points'=>(float)$q['points'],'state'=>($q['question_type']??'written')==='written'?'Öğretmen puanı':((float)$q['points']>0?'Doğru':'Boş / yanlış')];}
 }
 $binding=testQuery($db,'SELECT version_id,snapshot_json FROM exam_outcome_versions WHERE exam_id=?',[$r['exam_id']])->get_result()->fetch_assoc();$setting=testQuery($db,'SELECT threshold_basis FROM exam_outcome_thresholds WHERE exam_id=?',[$r['exam_id']])->get_result()->fetch_assoc();$threshold=(int)($setting['threshold_basis']??6000)/100;
 $snapshot=$binding?json_decode($binding['snapshot_json'],true,512,JSON_THROW_ON_ERROR):null;
 $links=testQuery($db,'SELECT * FROM question_outcome_links WHERE exam_id=?',[$r['exam_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
 $report=$binding&&$questions?outcomeStatistics($snapshot['outcomes']??[],$links,$questions,[['points'=>$points]],$threshold):null;
 return ['result'=>$r,'questions'=>$questions,'notice'=>$notice,'binding'=>$binding,'threshold'=>$threshold,'outcomes'=>$report];
}
