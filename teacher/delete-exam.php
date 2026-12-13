<?php
declare(strict_types=1);
require_once __DIR__.'/document-service.php';
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
if(($_SESSION['role']??'')!=='teacher'||empty($_SESSION['account_id'])){http_response_code(403);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])||($_POST['confirm']??'')!=='yes'){http_response_code(403);exit('Geçersiz silme isteği.');}
$db=database();$id=(int)($_POST['exam']??0);
try{
$db->begin_transaction();$exam=documentExam($db,$id,(int)$_SESSION['account_id'],true);documentWritable($exam);
foreach(['assessment_history_snapshots','exam_results','import_batches'] as $table){if(testQuery($db,"SELECT 1 FROM $table WHERE exam_id=? LIMIT 1",[$id])->get_result()->num_rows)throw new DomainException('Sonuç veya aktarım kaydı bulunan sınav silinemez.');}
if(testQuery($db,'SELECT 1 FROM published_result_totals p JOIN test_analyses a ON a.id=p.source_analysis_id WHERE a.exam_id=? LIMIT 1',[$id])->get_result()->num_rows)throw new DomainException('Yayımlanmış sonuçlar silinemez.');
if(testQuery($db,'SELECT 1 FROM exam_report_submissions WHERE exam_id=? LIMIT 1',[$id])->get_result()->num_rows)throw new DomainException('Bölüm başkanlığına gönderilmiş raporu bulunan sınav silinemez.');
$before=['exam'=>$exam,'workflow'=>testQuery($db,'SELECT * FROM exam_entry_workflows WHERE exam_id=?',[$id])->get_result()->fetch_assoc()];
testQuery($db,'DELETE FROM exam_entry_workflows WHERE exam_id=?',[$id]);
testQuery($db,'DELETE FROM written_entry_workflows WHERE exam_id=?',[$id]);
foreach(['test_analysis_rows','analysis_template_snapshots'] as $table)testQuery($db,"DELETE x FROM $table x JOIN test_analyses a ON a.id=x.analysis_id WHERE a.exam_id=?",[$id]);
foreach(['question_details','question_scores','structured_answers'] as $table)testQuery($db,"DELETE x FROM $table x JOIN exam_questions q ON q.id=x.question_id WHERE q.exam_id=?",[$id]);
foreach(['test_analyses','question_outcome_links','exam_outcome_thresholds','exam_outcome_versions','question_documents','exam_questions','test_answer_keys','test_booklet_settings','test_cancellation_settings','test_exam_settings'] as $table)testQuery($db,"DELETE FROM $table WHERE exam_id=?",[$id]);
testQuery($db,'DELETE FROM exams WHERE id=?',[$id]);
testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,reason) VALUES (?,?,?,?,?,?)',[(int)$_SESSION['account_id'],'exam_deleted','exam',$id,json_encode($before,JSON_UNESCAPED_UNICODE),'Öğretmen silme onayı verdi.']);
$db->commit();header('Location: ./?course='.(int)$exam['offering_id']);exit;
}catch(Throwable $e){$db->rollback();http_response_code($e instanceof DomainException?409:500);echo htmlspecialchars($e instanceof DomainException?$e->getMessage():'Sınav silinemedi; kayıtlar korundu.',ENT_QUOTES,'UTF-8');}
