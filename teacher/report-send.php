<?php
declare(strict_types=1);
require_once __DIR__.'/structured-common.php';
require_once __DIR__.'/report-submission-service.php';
if ($_SERVER['REQUEST_METHOD']!=='POST' || !is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) { http_response_code(403); exit('Geçersiz istek.'); }
$examId=(int)($_POST['exam']??0);
$analysisId=(int)($_POST['analysis']??0);
$back='./?view=detailed&exam='.$examId.($analysisId?'&analysis='.$analysisId:'');
try {
    if (!reportOwner($db=database(),$examId,(int)$_SESSION['account_id'])) throw new DomainException('Raporu yalnız dersin öğretmeni gönderebilir.');
    if ($analysisId) $_GET['analysis']=$analysisId;
    $_GET['exam']=$examId;
    require __DIR__.'/analysis-data.php';
    require_once __DIR__.'/outcome-statistics.php';
    $outcomes=$assessment['outcome_report']??outcomeStatistics($assessment['snapshot']['outcomes']??[],$assessment['links']??[],$questions,$records,(int)($assessment['setting']['threshold_basis']??6000)/100);
    $reviews=testQuery($db,'SELECT question_number,decision,teacher_text FROM exam_improvement_reviews WHERE exam_id=?',[$examId])->get_result()->fetch_all(MYSQLI_ASSOC);
    $snapshot=reportSubmissionSnapshot($exam,$stats,$questions,$outcomes,$reviews,$analysisId);
    $json=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $digest=hash('sha256',$json);
    $db->begin_transaction();
    testQuery($db,'SELECT id FROM exams WHERE id=? FOR UPDATE',[$examId]);
    $latest=latestReportSubmission($db,$examId);
    if ($latest && $latest['status']==='sent') throw new DomainException('Rapor zaten gönderildi. Yeni sürüm için önce revizyon istenmeli.');
    if ($latest && hash_equals($latest['source_sha256'],$digest)) throw new DomainException('Revizyon için rapor içeriğini güncelle.');
    $version=$latest?(int)$latest['version']+1:1;
    testQuery($db,'INSERT INTO exam_report_submissions(exam_id,version,status,snapshot_json,source_sha256,sent_by) VALUES (?, ?,\'sent\', ?, ?, ?)',[$examId,$version,$json,$digest,(int)$_SESSION['account_id']]);
    structuredAudit($db,'send_report',$examId,$latest?['version'=>$latest['version'],'status'=>$latest['status']]:null,['version'=>$version,'status'=>'sent'],'Öğretmen sınav raporunun sürümünü bölüm başkanına gönderdi.');
    $db->commit();
    $_SESSION['report_notice']='Raporun '.$version.'. sürümü bölüm başkanına gönderildi.';
} catch (Throwable $e) {
    if(isset($db))try{$db->rollback();}catch(Throwable $ignored){}
    $_SESSION['report_error']=$e instanceof DomainException?$e->getMessage():'Rapor gönderilemedi.';
}
header('Location: '.$back.'#report-submission');exit;
