<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once dirname(__DIR__).'/config/dean-rules.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf'] ?? null)
    || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) { http_response_code(403); exit('Geçersiz istek.'); }
$offering=(int)($_POST['course']??0);
try {
    $db=database();$db->begin_transaction();
    $s=testQuery($db,"SELECT o.id FROM course_offerings o JOIN offering_term_status t ON t.offering_id=o.id WHERE o.id=? AND o.status='active' AND t.status='open' AND EXISTS(SELECT 1 FROM account_course_access a WHERE a.offering_id=o.id AND a.account_id=?) FOR UPDATE",[$offering,(int)$_SESSION['account_id']])->get_result()->fetch_assoc();
    if(!$s)throw new DomainException('Ders planı bu dönem için düzenlenemez.');
    if(testQuery($db,"SELECT offering_id FROM offering_rule_snapshots WHERE offering_id=? UNION ALL SELECT offering_id FROM exam_results WHERE offering_id=? AND status='approved' LIMIT 1",[$offering,$offering])->get_result()->num_rows)throw new DomainException('Notları kesinleşmiş dersin planı değiştirilemez.');
    $parseWeight=static function($raw):float{if(!is_string($raw)||!preg_match('/^(?:100(?:[.,]0{1,2})?|\d{1,2}(?:[.,]\d{1,2})?)$/D',$raw))throw new DomainException('Her ağırlık 0–100 arasında, en fazla iki ondalık basamaklı olmalı.');return (float)str_replace(',','.',$raw);};
    $primary=[];$groups=[];foreach(['midterm','final'] as $group){$primary[$group]=$parseWeight($_POST['primary'][$group]??null);foreach([$group,'project','homework','practical','quiz'] as $part)$groups[$group][$part]=$parseWeight($_POST['groups'][$group][$part]??null);}
    $weights=groupedAssessmentPlan($primary,$groups);
    $reason=trim((string)($_POST['reason']??''));if(mb_strlen($reason)<5||mb_strlen($reason)>1000)throw new DomainException('Ders planı değişikliği için 5–1000 karakterlik gerekçe yaz.');
    $before=testQuery($db,'SELECT weights_json,updated_by,updated_at FROM offering_assessment_plans WHERE offering_id=? FOR UPDATE',[$offering])->get_result()->fetch_assoc();
    testQuery($db,'INSERT INTO offering_assessment_plans(offering_id,weights_json,updated_by) VALUES (?,?,?) ON DUPLICATE KEY UPDATE weights_json=VALUES(weights_json),updated_by=VALUES(updated_by)',[$offering,json_encode($weights,JSON_THROW_ON_ERROR),(int)$_SESSION['account_id']]);
    testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[(int)$_SESSION['account_id'],'course_assessment_plan','course_offering',$offering,json_encode($before,JSON_THROW_ON_ERROR),json_encode(['weights'=>$weights],JSON_THROW_ON_ERROR),$reason]);
    $db->commit();$_SESSION['course_plan_notice']='Ders planı kaydedildi; dönem sonu sonuçları yeni ağırlıklarla hesaplandı.';
}catch(Throwable $e){if(isset($db))try{$db->rollback();}catch(Throwable $ignored){}$_SESSION['course_plan_error']=$e instanceof DomainException?$e->getMessage():'Ders planı kaydedilemedi.';}
header('Location: term-results.php?course='.$offering);exit;
