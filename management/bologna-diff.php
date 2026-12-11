<?php
declare(strict_types=1);
// Compare the values that approval will actually save; unavailable data keeps old values.
function bolognaDifference(mysqli $db,int $department,array $row):array{
 $old=mq($db,'SELECT * FROM bologna_versions WHERE department_id=? AND code=? ORDER BY id DESC LIMIT 1',[$department,$row['code']])->get_result()->fetch_assoc();
 $pending=empty($row['staff_attempted'])&&($row['staff_status']??'unavailable')==='unavailable';
 if(!$old)return ['group'=>'changed','fields'=>['Yeni ders']];
 $fields=[];
 foreach(['code'=>'Kod','name'=>'Ders adı','semester'=>'Yarıyıl','ects'=>'AKTS','credit'=>'Kredi','theory_hours'=>'Teorik saat','practice_hours'=>'Uygulama saati'] as $key=>$label){
  $next=$row[$key]??null;$prev=$old[$key]??null;if(in_array($key,['credit','theory_hours','practice_hours'],true)&&$next===null)$next=$prev;
  $same=in_array($key,['code','name'],true)?(string)$next===(string)$prev:($next===null&&$prev===null||$next!==null&&$prev!==null&&(float)$next===(float)$prev);
  if(!$same)$fields[]=$label;
 }
 $staff=mq($db,'SELECT names_json FROM bologna_version_staff WHERE version_id=?',[$old['id']])->get_result()->fetch_assoc();$previous=$staff?json_decode($staff['names_json'],true):[];
 $next=($row['staff_status']??'unavailable')==='unavailable'&&$staff?$previous:($row['instructors']??[]);
 if(!$staff||$next!==$previous)$fields[]=$staff?'Öğretim elemanı':'Hoca bilgisi kaydı';
 $out=mq($db,'SELECT code,description FROM learning_outcomes WHERE version_id=? ORDER BY id',[$old['id']])->get_result()->fetch_all(MYSQLI_ASSOC);
 if(($row['outcome_status']??'')==='found'&&($row['outcomes']??[])!==$out)$fields[]='Öğrenme çıktıları';
 return ['group'=>$pending?'pending':($fields?'changed':'same'),'fields'=>$fields];
}
