<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/improvement-suggestions.php';
require_once __DIR__.'/improvement-ai-service.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Geçersiz istek.');}
$analysisId=(int)($_GET['analysis']??0);$examId=(int)($_GET['exam']??0);$query=$analysisId?'analysis='.$analysisId:'exam='.$examId;
try{
 if(($_POST['ai_consent']??'')!=='yes')throw new DomainException('Kimliksiz toplu verilerin Gemini’ye gönderilmesini onayla.');
 require __DIR__.'/analysis-data.php';
 $evidence=improvementSuggestions($stats['items'],$assessment['outcome_report']??[],$assessment['links']??[],count($records));
 $generated=improvementAiActions($evidence,null,true);
 $db->begin_transaction();
 testQuery($db,'INSERT INTO exam_improvement_ai_drafts(exam_id,analysis_id,model_name,evidence_json,suggestions_json,generated_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE analysis_id=VALUES(analysis_id),model_name=VALUES(model_name),evidence_json=VALUES(evidence_json),suggestions_json=VALUES(suggestions_json),generated_by=VALUES(generated_by),generated_at=CURRENT_TIMESTAMP',[$examId,$analysisId,$generated['model'],json_encode($evidence,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($generated['actions'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),(int)$_SESSION['account_id']]);
 testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,after_json,reason) VALUES (?,?,?,?,?,?)',[(int)$_SESSION['account_id'],'improvement_ai_draft','exam',$examId,json_encode(['model'=>$generated['model'],'questions'=>array_keys($generated['actions']),'analysis_id'=>$analysisId],JSON_THROW_ON_ERROR),'Kimliksiz toplu verilerle AI iyileştirme taslağı üretildi.']);
 $db->commit();$_SESSION['improvement_notice']='Gemini önerileri oluşturuldu. Öğretmen onayından sonra rapora girer.';
}catch(Throwable $e){if(isset($db))try{$db->rollback();}catch(Throwable $ignored){}$_SESSION['improvement_error']=$e instanceof DomainException?$e->getMessage():'AI önerisi oluşturulamadı; mevcut rapor korundu.';}
header('Location: detailed.php?'.$query.'#improvements');exit;
