<?php
require_once __DIR__.'/common.php';require_once __DIR__.'/bologna-staff.php';require_once __DIR__.'/bologna-diff.php';
if ($isDean) { http_response_code(403); exit('Bologna yönetimi yalnız bölüm başkanına açıktır.'); }
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try{
 if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);throw new DomainException('Geçersiz istek.');}
 $department=(int)($_POST['department']??0);$pending=$_SESSION['bologna_preview']??null;
 if(!mayDepartment($department)||!$pending||$pending['department']!==$department||time()-$pending['created']>1800){http_response_code(409);throw new DomainException('Önizleme değişti veya süresi doldu. Dersleri tekrar getir.');}
 if((string)($_POST['generation']??'')!==(string)$pending['created']){http_response_code(409);throw new DomainException('Başka bir önizleme açıldı.');}
 $dept=mq($db,'SELECT bologna_url FROM departments WHERE id=?',[$department])->get_result()->fetch_assoc();$indices=[];$rows=[];
 foreach($pending['rows'] as $i=>$r)if(empty($r['staff_attempted'])&&($r['staff_status']??'unavailable')==='unavailable'){$indices[]=$i;$rows[]=$r;if(count($rows)===8)break;}
 session_write_close();$fetched=$rows?bolognaFetchStaff($rows,basename(parse_url($dept['bologna_url'],PHP_URL_PATH))):[];session_start();
 $current=$_SESSION['bologna_preview']??null;if((int)($_SESSION['account_id']??0)!==$actor||!$current||$current['department']!==$department||$current['created']!==$pending['created']){http_response_code(409);throw new DomainException('Oturum veya önizleme değişti.');}
 $updates=[];foreach($fetched as $j=>$r){$r['staff_attempted']=true;$_SESSION['bologna_preview']['rows'][$indices[$j]]=$r;$updates[]=['difference'=>bolognaDifference($db,$department,$r),'index'=>$indices[$j],'names'=>$r['instructors'],'status'=>$r['staff_status'],'credit'=>$r['credit']??null,'outcome_status'=>$r['outcome_status']??'unavailable','outcome_count'=>count($r['outcomes']??[]),'outcomes'=>$r['outcomes']??[]];}
 $all=$_SESSION['bologna_preview']['rows'];$done=count(array_filter($all,fn($r)=>!empty($r['staff_attempted'])||($r['staff_status']??'unavailable')!=='unavailable'));session_write_close();
 echo json_encode(['preview_digest'=>hash('sha256',json_encode($all)),'updates'=>$updates,'done'=>$done,'total'=>count($all),'finished'=>$done===count($all)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(DomainException $e){echo json_encode(['error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
