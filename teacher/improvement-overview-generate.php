<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/improvement-overview-service.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Geçersiz istek.');}
$analysisId=(int)($_GET['analysis']??0);$examId=(int)($_GET['exam']??0);$query=$analysisId?'analysis='.$analysisId:'exam='.$examId;
try{
 if(($_POST['ai_consent']??'')!=='yes')throw new DomainException('Kimliksiz toplu verilerin Gemini’ye gönderimini onayla.');
 require __DIR__.'/analysis-data.php';
 if(testQuery($db,'SELECT 1 FROM exam_improvement_reviews WHERE exam_id=? AND question_number=0',[$examId])->get_result()->num_rows)throw new DomainException('Genel değerlendirme zaten kaydedildi.');
 require_once __DIR__.'/outcome-statistics.php';$report=$assessment['outcome_report']??outcomeStatistics($assessment['snapshot']['outcomes']??[],$assessment['links']??[],$questions,$records,60);
 $evidence=improvementOverviewEvidence($stats,$report);$result=generateImprovementOverview($evidence,null,true);
 $db->begin_transaction();testQuery($db,'INSERT INTO exam_improvement_overview_drafts(exam_id,analysis_id,model_name,evidence_json,draft_text,generated_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE analysis_id=VALUES(analysis_id),model_name=VALUES(model_name),evidence_json=VALUES(evidence_json),draft_text=VALUES(draft_text),generated_by=VALUES(generated_by),generated_at=CURRENT_TIMESTAMP',[$examId,$analysisId,$result['model'],json_encode($evidence,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$result['text'],(int)$_SESSION['account_id']]);structuredAudit($db,'improvement_overview_draft',$examId,null,['model'=>$result['model'],'analysis_id'=>$analysisId],'Kimliksiz toplu sınav verileriyle genel değerlendirme taslağı üretildi.');$db->commit();$_SESSION['improvement_notice']='Genel AI taslağı hazır. İnceleyip kaydedebilirsin.';
}catch(Throwable $e){if(isset($db))try{$db->rollback();}catch(Throwable $ignored){}$_SESSION['improvement_error']=$e instanceof DomainException?$e->getMessage():'Genel AI taslağı oluşturulamadı. Elle devam edebilirsin.';}
header('Location: detailed.php?'.$query.'#improvements');exit;
