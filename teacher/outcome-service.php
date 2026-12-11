<?php
declare(strict_types=1);
require_once __DIR__.'/test-functions.php';
function outcomeExam(mysqli $db,int $id,bool $lock=false):array {
 $e=testQuery($db,"SELECT e.*,o.course_id,o.status offering_status,tm.status term_status,c.name,c.code,t.academic_year FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id JOIN offering_term_status tm ON tm.offering_id=o.id WHERE e.id=? AND EXISTS(SELECT 1 FROM account_course_access a WHERE a.offering_id=o.id AND a.account_id=?)".($lock?' FOR UPDATE':''),[$id,$_SESSION['account_id']])->get_result()->fetch_assoc();
 if(!$e){http_response_code(404);exit('Sınav bulunamadı veya erişim yetkin yok.');}return $e;
}
function outcomeQuestions(mysqli $db,array $e):array {
 if($e['format']==='test'){$r=testQuery($db,'SELECT question_count FROM test_exam_settings WHERE exam_id=?',[$e['id']])->get_result()->fetch_assoc();$n=(int)($r['question_count']??0);$q=[];for($i=1;$i<=$n;$i++)$q[]=['question_number'=>$i,'max_points'=>100/$n];return $q;}
 return testQuery($db,'SELECT question_number,max_points FROM exam_questions WHERE exam_id=? ORDER BY question_number',[$e['id']])->get_result()->fetch_all(MYSQLI_ASSOC);
}
function outcomeLocked(mysqli $db,array $e):bool {
 if(in_array($e['format'],['written','mixed'],true))return $e['status']==='published'||$e['offering_status']!=='active'||$e['term_status']!=='open'||testQuery($db,"SELECT id FROM exam_results WHERE exam_id=? AND status='approved' UNION ALL SELECT id FROM assessment_history_snapshots WHERE exam_id=? LIMIT 1",[$e['id'],$e['id']])->get_result()->num_rows>0;
 return $e['status']==='published'||$e['offering_status']!=='active'||$e['term_status']!=='open'||testQuery($db,'SELECT id FROM exam_results WHERE exam_id=? UNION ALL SELECT id FROM test_analyses WHERE exam_id=? UNION ALL SELECT id FROM import_batches WHERE exam_id=? LIMIT 1',[$e['id'],$e['id'],$e['id']])->get_result()->num_rows>0;
}
function outcomeLinks(array $input,array $questions,array $outcomes):array {
 $valid=array_fill_keys(array_map('intval',array_column($outcomes,'id')),true);$numbers=array_fill_keys(array_map('intval',array_column($questions,'question_number')),true);$rows=[];
 foreach($input as $number=>$links){if(!isset($numbers[$number])||!is_array($links))throw new DomainException('Soru verisi geçersiz.');$sum=0;$primary=0;
  foreach($links as $oid=>$v){if(!is_array($v))throw new DomainException('Çıktı verisi geçersiz.');$share=$v['share']??'';if($share===''||$share==='0')continue;
   if(!isset($valid[$oid])||!is_string($share)||!preg_match('/^(?:\d{1,2}|100)(?:[.,]\d{1,2})?$/D',$share))throw new DomainException('Puan payı 0–100 arasında, en fazla iki ondalık olmalı.');
   $basis=(int)round((float)str_replace(',','.',$share)*100);$type=$v['type']??'';if($basis<1||$basis>10000||!in_array($type,['primary','secondary'],true))throw new DomainException('Puan payı veya ilişki türü geçersiz.');
   $sum+=$basis;$primary+=($type==='primary'?1:0);$rows[]=['question'=>(int)$number,'outcome'=>(int)$oid,'basis'=>$basis,'type'=>$type];
  }
  if($sum!==0&&($sum!==10000||$primary!==1))throw new DomainException('Eşleştirilen her soruda payların toplamı %100 ve tam bir birincil çıktı olmalı.');
 }return $rows;
}
