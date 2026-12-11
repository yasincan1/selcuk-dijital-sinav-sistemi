<?php
declare(strict_types=1);
require_once __DIR__.'/test-functions.php';
require_once dirname(__DIR__).'/config/optical-template.php';

/** Caller may own the transaction for a rollback-only acceptance test. */
function createTestAnalysis(mysqli $db,array $exam,array $key,array $roster,array $rows,string $answerFile,string $rosterFile,string $doublePolicy,int $templateId,int $actor,bool $ownTransaction=true):int {
 if(!in_array($doublePolicy,['zero','review'],true))throw new DomainException('Çift işaret kuralı geçersiz.');
 if(count($key)!==(int)$exam['question_count'])throw new DomainException('Cevap anahtarı soru sayısıyla uyuşmuyor.');
 if($ownTransaction)$db->begin_transaction();
 try{
  $examId=(int)$exam['id'];
  $locked=testQuery($db,'SELECT s.question_count,o.status,tm.status term_status FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN offering_term_status tm ON tm.offering_id=o.id JOIN test_exam_settings s ON s.exam_id=e.id WHERE e.id=? FOR UPDATE',[$examId])->get_result()->fetch_assoc();
  if(!$locked||$locked['status']!=='active'||$locked['term_status']!=='open'||(int)$locked['question_count']!==(int)$exam['question_count'])throw new DomainException('Sınav ayarları değişti. Sayfayı yenile.');
  $template=$templateId?activeOpticalTemplate($db,(int)$exam['offering_id'],$templateId):null;
  $cancelSettings=testQuery($db,'SELECT cancelled_json,policy FROM test_cancellation_settings WHERE exam_id=?',[$examId])->get_result()->fetch_assoc();
  $cancelled=$cancelSettings?json_decode($cancelSettings['cancelled_json'],true):[];$cancelPolicy=$cancelSettings['policy']??'full';cancellationQuestions($cancelled,count($key),$cancelPolicy);
  $bookSettings=testQuery($db,'SELECT books_json FROM test_booklet_settings WHERE exam_id=?',[$examId])->get_result()->fetch_assoc();
  $books=$bookSettings?json_decode($bookSettings['books_json'],true):[];if($books)$books['A']=['answers'=>$key,'mapping'=>range(1,count($key))];
  $enrolledRows=testQuery($db,'SELECT s.id,s.student_number,s.name FROM enrollments e JOIN students s ON s.id=e.student_id WHERE e.offering_id=?',[$exam['offering_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
  $enrolled=array_column($enrolledRows,null,'student_number');$numbers=array_count_values(array_column($rows,'number'));
  testQuery($db,'UPDATE test_exam_settings SET double_policy=? WHERE exam_id=?',[$doublePolicy,$examId]);
  testQuery($db,'INSERT INTO test_analyses(exam_id,teacher_id,answer_filename,roster_filename,roster_json,key_json,question_count) VALUES (?,?,?,?,?,?,?)',[
   $examId,$exam['teacher_id'],$answerFile,$rosterFile,json_encode(array_values($roster),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($key,JSON_THROW_ON_ERROR),$exam['question_count']
  ]);
  $analysisId=(int)$db->insert_id;
  testQuery($db,'INSERT INTO analysis_template_snapshots(analysis_id,template_id,config_json,term_id,effective_at) VALUES (?,?,?,?,?)',[
   $analysisId,$templateId,$template['config_json']??json_encode(['format'=>'builtin','version'=>1,'separator'=>';','booklet'=>'optional']),$exam['term_id'],$template['effective_at']??null
  ]);
  testQuery($db,'UPDATE test_analyses SET cancelled_json=?,cancellation_policy=?,booklets_json=?,double_policy=? WHERE id=?',[
   json_encode($cancelled),$cancelPolicy,json_encode($books?:new stdClass()),$doublePolicy,$analysisId
  ]);
  foreach($rows as $row){
   $match=testMatch($row,$roster,$enrolled,$numbers[$row['number']]>1);
   $book=bookletRow($row['answers'],$row['booklet'],$books,$key,$cancelled,$cancelPolicy);$score=$book['score'];
   if($book['state']!=='valid'){$match['status']='review';$match['matched']=null;$match['reason']='Kitapçık eksik/tanımsız. Önce kitapçığı düzelt.';}
   testQuery($db,'INSERT INTO test_analysis_rows(analysis_id,line_number,student_number,student_name,answers_json,correct_count,wrong_count,blank_count,score,match_status,candidate_student_id,matched_student_id,match_reason) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',[
    $analysisId,$row['line'],$row['number'],$row['name'],json_encode($book['answers'],JSON_THROW_ON_ERROR),$score['correct'],$score['wrong'],$score['blank'],$score['score'],$match['status'],$match['candidate'],$match['matched'],$match['reason']
   ]);
   $rowId=(int)$db->insert_id;
   testQuery($db,'UPDATE test_analysis_rows SET booklet=?,booklet_status=?,raw_answers_json=?,double_count=?,scan_answers_json=?,cancelled_count=? WHERE id=?',[
    $book['booklet'],$book['state'],json_encode($row['answers']),$score['double'],json_encode($row['answers']),count($cancelled),$rowId
   ]);
  }
  testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[
   $actor,'test_analysis_created','test_analysis',$analysisId,null,json_encode(['exam_id'=>$examId,'rows'=>count($rows),'question_count'=>(int)$exam['question_count'],'double_policy'=>$doublePolicy],JSON_THROW_ON_ERROR),'Öğretmen optik okuyucu sonuçlarını yükleyip analiz oluşturdu.'
  ]);
  if($ownTransaction)$db->commit();return $analysisId;
 }catch(Throwable $error){if($ownTransaction)$db->rollback();throw $error;}
}
