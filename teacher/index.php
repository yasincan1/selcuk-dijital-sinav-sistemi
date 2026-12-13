<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/workflow.php';
require_once __DIR__.'/self-course-service.php';
require_once dirname(__DIR__).'/config/dean-rules.php';
if(($_SESSION['role']??null)!=='teacher'||empty($_SESSION['account_id'])){header('Location: ../');exit;}
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function queryTeacher(mysqli $db,string $sql,array $values=[]):mysqli_stmt{
 $s=$db->prepare($sql);if($values)$s->bind_param(str_repeat('s',count($values)),...$values);$s->execute();return $s;
}
function auditExamSetup(mysqli $db,int $examId,$before,array $after):void{
 queryTeacher($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[(int)$_SESSION['account_id'],'exam_setup','exam',$examId,json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($after,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'Öğretmen sınav biçimini ve soru sayısını kaydetti.']);
}
function testQueryOutcomeBound(mysqli $db,int $id):bool{return queryTeacher($db,'SELECT exam_id FROM exam_outcome_versions WHERE exam_id=?',[$id])->get_result()->num_rows>0;}
$teacherViews=['written-files'=>['title'=>'Sınıf listesi','url'=>'written-files.php?embed=1&exam='.(int)($_GET['exam']??0)],'outcomes'=>['title'=>'Öğrenme çıktıları','url'=>'outcomes.php?embed=1&exam='.(int)($_GET['exam']??0)],'publish'=>['title'=>'Notları onayla','url'=>'publish.php?embed=1&analysis='.(int)($_GET['analysis']??0).'&exam='.(int)($_GET['exam']??0)],'analysis'=>['title'=>'Sınav analizi','url'=>'analysis.php?embed=1&id='.(int)($_GET['analysis']??0)],'detailed'=>['title'=>'Sınav başarı analiz raporu','url'=>'detailed.php?embed=1&analysis='.(int)($_GET['analysis']??0).'&exam='.(int)($_GET['exam']??0).(($_GET['from']??'')==='history'?'&from=history':'')],'question_ai'=>['title'=>'Sınav kâğıdını ayrıştır','url'=>'question-ai.php?embed=1&exam='.(int)($_GET['exam']??0)],'entry'=>['title'=>'Yeni sınav girişi','url'=>'exam-entry.php?embed=1&exam='.(int)($_GET['exam']??0).(isset($_GET['step'])?'&step='.max(1,min(5,(int)$_GET['step'])):'')],'history'=>['title'=>'Geçmiş sınavlar','url'=>'history.php'],'results'=>['title'=>'Dönem sonu ve karşılaştırma','url'=>'term-results.php'],'workflow'=>['title'=>'Sınav hazırlığı','url'=>'upload.php?exam='.(int)($_GET['exam']??0)],'questions'=>['title'=>'Soru ve puan dağılımı','url'=>'questions.php?embed=1&exam='.(int)($_GET['exam']??0).'&count='.(int)($_GET['count']??4)],'grading'=>['title'=>'Not girişi','url'=>'grading.php?embed=1&exam='.(int)($_GET['exam']??0).(isset($_GET['student'])?'&student='.(int)$_GET['student']:'').(isset($_GET['ok'])?'&ok=1':'')],'helpers'=>['title'=>'Ders yardımcıları','url'=>'helpers.php?course='.(int)($_GET['course']??0)]];
$teacherViews['detailed']['url'].='&sample_count='.max(1,min(10,(int)($_GET['sample_count']??1)));
$teacherViews['logs']=['title'=>'İşlem kayıtları','url'=>'../management/logs.php'];
$teacherView=is_string($_GET['view']??null)&&isset($teacherViews[$_GET['view']])?$_GET['view']:'';
$fromHistory=$teacherView==='detailed'&&($_GET['from']??'')==='history';
$canManage=false;
$error=null;$offeringId=(int)($_POST['offering_id']??$_GET['course']??0);
$type=is_string($_POST['exam_type']??$_GET['type']??null)?($_POST['exam_type']??$_GET['type']):'midterm';
$types=examTypes();if(!isset($types[$type]))$type='midterm';
$count=(int)($_POST['question_count']??20);$format=$_POST['format']??'test';
try{
 $db=database();
 $teacher=queryTeacher($db,"SELECT t.id,t.name,a.username FROM user_accounts a JOIN teachers t ON t.id=a.teacher_id WHERE a.id=? AND a.role='teacher'",[(int)$_SESSION['account_id']])->get_result()->fetch_assoc();
 if(!$teacher){$_SESSION=[];session_destroy();header('Location: ../');exit;}
 $canManage=queryTeacher($db,'SELECT department_id FROM department_chairs WHERE account_id=?',[$_SESSION['account_id']])->get_result()->num_rows>0;
 if($canManage){$teacherViews['progress']=['title'=>'Bölüm değerlendirme takibi','url'=>'../management/progress.php'];$teacherViews['reports']=['title'=>'Bölüm raporları','url'=>'../management/reports.php'];$teacherViews['accounts']=['title'=>'Kullanıcı yönetimi','url'=>'../management/local-users.php'];$teacherViews['management']=['title'=>'Akademik yönetim','url'=>'../management/'];$teacherViews['bologna']=['title'=>'Bologna ve ders çıktıları','url'=>'../management/bologna.php'];if(in_array($_GET['view']??'',['management','bologna','accounts','progress','reports'],true))$teacherView=$_GET['view'];}
 $courses=queryTeacher($db,"SELECT o.id,o.status,c.code,c.name,t.academic_year,t.semester,o.section FROM course_offerings o JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id WHERE EXISTS(SELECT 1 FROM account_course_access aca WHERE aca.offering_id=o.id AND aca.account_id=?) AND o.status='active' AND NOT EXISTS(SELECT 1 FROM offering_term_status tm WHERE tm.offering_id=o.id AND tm.status<>'open') ORDER BY t.academic_year DESC,t.semester,c.code",[$_SESSION['account_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
 $selfCourseDepartments=selfCourseDepartments($db,(int)$_SESSION['account_id']);
 $selfCourseTerms=selfCourseTerms($db,(int)$_SESSION['account_id']);
 $course=null;foreach($courses as $c)if((int)$c['id']===$offeringId)$course=$c;
 $componentWeight=$course?(componentWeights(offeringRules($db,$offeringId))[$type==='resit'?'final':$type]??0):null;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $postedType=$_POST['exam_type']??null;
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))$error='Geçersiz istek. Sayfayı yenile.';
  elseif(!$course)$error='Kendi derslerinden birini seç.';
  elseif($course['status']==='archived')$error='Arşivlenmiş dönem değiştirilemez.';
  elseif(!is_string($postedType)||!isset($types[$postedType]))$error='Geçerli bir sınav türü seç.';
  elseif(!in_array($format,['test','written','mixed'],true))$error='Geçerli bir sınav biçimi seç.';
  elseif(filter_var($_POST['question_count']??null,FILTER_VALIDATE_INT)===false||$count<1||$count>200)$error='Soru sayısı 1 ile 200 arasında tam sayı olmalı.';
  elseif($format==='mixed'&&$count<2)$error='Karma sınav için en az iki soru seç.';
  else{
   $db->begin_transaction();
   try{
    $locked=queryTeacher($db,'SELECT o.status FROM course_offerings o WHERE o.id=? AND EXISTS(SELECT 1 FROM account_course_access aca WHERE aca.offering_id=o.id AND aca.account_id=?) AND NOT EXISTS(SELECT 1 FROM offering_term_status tm WHERE tm.offering_id=o.id AND tm.status<>\'open\') FOR UPDATE',[$offeringId,$_SESSION['account_id']])->get_result()->fetch_assoc();
    if(!$locked||$locked['status']==='archived')throw new DomainException('Bu ders değiştirilemez.');
    $exam=queryTeacher($db,'SELECT e.id,e.status,e.format,e.requested_question_count,s.question_count test_question_count FROM exams e LEFT JOIN test_exam_settings s ON s.exam_id=e.id WHERE e.offering_id=? AND e.exam_type=? FOR UPDATE',[$offeringId,$type])->get_result()->fetch_assoc();
    if($exam && testQueryOutcomeBound($db,(int)$exam['id'])){
     $same=$format===$exam['format'];
     $old=queryTeacher($db,'SELECT question_count FROM test_exam_settings WHERE exam_id=?',[$exam['id']])->get_result()->fetch_assoc();
     if(!$same||($format==='test'&&(int)($old['question_count']??0)!==$count))throw new DomainException('Çıktı sürümü sabitlenmiş sınavın biçimi ve soru sayısı değiştirilemez.');
    }
    if($format!=='test'){
     if($exam && $exam['format']===$format){$prior=queryTeacher($db,'SELECT requested_question_count FROM exams WHERE id=?',[$exam['id']])->get_result()->fetch_assoc();queryTeacher($db,'UPDATE exams SET requested_question_count=COALESCE(requested_question_count,?) WHERE id=?',[$count,$exam['id']]);if($prior['requested_question_count']===null)auditExamSetup($db,(int)$exam['id'],['format'=>$exam['format'],'question_count'=>null],['format'=>$format,'question_count'=>$count]);$db->commit();header('Location: ./?view=questions&exam='.$exam['id'].'&count='.$count);exit;}
     if($exam){
      $used=queryTeacher($db,'SELECT id FROM exam_results WHERE exam_id=? UNION ALL SELECT id FROM import_batches WHERE exam_id=? UNION ALL SELECT id FROM test_analyses WHERE exam_id=?',[$exam['id'],$exam['id'],$exam['id']])->get_result()->num_rows;
      if($used || $exam['status']==='published')throw new DomainException('Not veya analiz içeren sınavın biçimi değiştirilemez.');
      queryTeacher($db,'DELETE d FROM question_details d JOIN exam_questions q ON q.id=d.question_id WHERE q.exam_id=?',[$exam['id']]);
     queryTeacher($db,'DELETE FROM exam_questions WHERE exam_id=?',[$exam['id']]);
      queryTeacher($db,'DELETE FROM test_booklet_settings WHERE exam_id=?',[$exam['id']]);queryTeacher($db,'DELETE FROM test_answer_keys WHERE exam_id=?',[$exam['id']]);queryTeacher($db,'DELETE FROM test_exam_settings WHERE exam_id=?',[$exam['id']]);
      queryTeacher($db,'UPDATE exams SET format=? WHERE id=?',[$format,$exam['id']]);$structuredId=$exam['id'];
     }else{queryTeacher($db,'INSERT INTO exams(offering_id,exam_type,format) VALUES (?,?,?)',[$offeringId,$type,$format]);$structuredId=$db->insert_id;}
     queryTeacher($db,'UPDATE exams SET requested_question_count=? WHERE id=?',[$count,$structuredId]);auditExamSetup($db,(int)$structuredId,$exam,['offering_id'=>$offeringId,'exam_type'=>$type,'format'=>$format,'question_count'=>$count]);$db->commit();header('Location: ./?view=questions&exam='.$structuredId.'&count='.$count);exit;
    }
    if($exam){
     $existing=queryTeacher($db,"SELECT s.question_count,e.format FROM test_exam_settings s JOIN exams e ON e.id=s.exam_id WHERE s.exam_id=?",[$exam['id']])->get_result()->fetch_assoc();
     if($existing && $existing['format']==='test' && (int)$existing['question_count']===$count){
      $db->commit();
      header('Location: ./?view=entry&exam='.$exam['id']);exit;
     }
     $hasResults=queryTeacher($db,'SELECT id FROM exam_results WHERE exam_id=? LIMIT 1',[$exam['id']])->get_result()->num_rows;
     $hasImports=queryTeacher($db,'SELECT id FROM import_batches WHERE exam_id=? LIMIT 1',[$exam['id']])->get_result()->num_rows;
     $hasAnalyses=queryTeacher($db,'SELECT id FROM test_analyses WHERE exam_id=? LIMIT 1',[$exam['id']])->get_result()->num_rows;
     if($hasAnalyses)throw new DomainException('Bu sınavın önceki analizleri var. Soru sayısını değiştirmek yerine kayıtlı soru sayısıyla devam et.');
     if($exam['status']==='published'||$hasResults||$hasImports)throw new DomainException('Not girilmiş veya dosya yüklenmiş sınavın yapısı değiştirilemez.');
     queryTeacher($db,'DELETE d FROM question_details d JOIN exam_questions q ON q.id=d.question_id WHERE q.exam_id=?',[$exam['id']]);
     queryTeacher($db,'DELETE FROM exam_questions WHERE exam_id=?',[$exam['id']]);
     queryTeacher($db,"UPDATE exams SET format='test' WHERE id=?",[$exam['id']]);$examId=$exam['id'];
    }else{queryTeacher($db,"INSERT INTO exams(offering_id,exam_type,format) VALUES (?,?,'test')",[$offeringId,$type]);$examId=$db->insert_id;}
    queryTeacher($db,'INSERT INTO test_exam_settings(exam_id,question_count) VALUES (?,?) ON DUPLICATE KEY UPDATE question_count=VALUES(question_count)',[$examId,$count]);
    queryTeacher($db,'DELETE FROM test_answer_keys WHERE exam_id=?',[$examId]);queryTeacher($db,'DELETE FROM test_booklet_settings WHERE exam_id=?',[$examId]);
    auditExamSetup($db,(int)$examId,$exam,['offering_id'=>$offeringId,'exam_type'=>$type,'format'=>'test','question_count'=>$count]);$db->commit();$_SESSION['exam_saved']=true;header('Location: ./?view=entry&exam='.$examId);exit;
   }catch(Throwable $e){$db->rollback();throw $e;}
  }
 }
 $exam=null;$settings=null;
 if($course){
  $exam=queryTeacher($db,'SELECT id,format,status FROM exams WHERE offering_id=? AND exam_type=?',[$offeringId,$type])->get_result()->fetch_assoc();
  if($exam)$settings=queryTeacher($db,'SELECT question_count,total_points FROM test_exam_settings WHERE exam_id=?',[$exam['id']])->get_result()->fetch_assoc();
  if($_SERVER['REQUEST_METHOD']!=='POST'){
   if($settings)$count=(int)$settings['question_count'];
   if($exam){$format=$exam['format'];if($format!=='test'){$n=queryTeacher($db,'SELECT COUNT(*) FROM exam_questions WHERE exam_id=?',[$exam['id']])->get_result()->fetch_row()[0];if($n)$count=(int)$n;}}
  }
 }
}catch(DomainException $e){$error=$e->getMessage();$exam=null;$settings=null;}catch(mysqli_sql_exception $e){appErrorLog($e->getMessage());http_response_code(503);exit('Sınav hizmetine şu anda ulaşılamıyor.');}
$saved=!empty($_SESSION['exam_saved']);unset($_SESSION['exam_saved']);
$selfCourseOk=$_SESSION['self_course_ok']??null;unset($_SESSION['self_course_ok']);
$selfCourseError=$_SESSION['self_course_error']??null;unset($_SESSION['self_course_error']);
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Öğretmen · Sınav hazırlığı</title><link rel="stylesheet" href="../assets/dean.css"><link rel="stylesheet" href="../assets/teacher.css?v=3"><link rel="stylesheet" href="../assets/dean-layout.css?v=8"><link rel="stylesheet" href="../assets/teacher-theme.css?v=1"><link rel="stylesheet" href="../assets/navigation.css?v=11"><script src="/bmu/assets/form-validation.js?v=4" defer></script><link rel="stylesheet" href="../assets/teacher-workspace.css?v=1"><link rel="stylesheet" href="../assets/exam-entry.css?v=25"><link rel="stylesheet" href="../assets/self-course.css?v=2"></head><body class="dean-page teacher-page teacher-screen">
<header><a href="./" class="brand"><img src="../assets/selcuk-logo.png" alt="Selçuk Üniversitesi logosu"><div><strong>Selçuk Üniversitesi</strong><small>Dijital Sınav Sistemi</small></div></a><div class="header-actions"><form method="post" action="../logout.php"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button class="logout-icon" type="submit" title="Çıkış yap" aria-label="Çıkış yap"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4M14 8l4 4-4 4M8 12h10"/></svg></button></form></div></header>
<main><div class="layout"><aside class="dean-sidebar"><div class="sidebar-account"><div><span class="role-label">ÖĞRETMEN HESABI</span><strong><?=h($teacher['name'])?></strong></div></div><span class="nav-caption">SINAV YÖNETİMİ</span><nav aria-label="Öğretmen menüsü"><a href="./" <?=!$fromHistory&&!in_array($teacherView,['history','results','logs','management','bologna','accounts','progress','reports'],true)?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h12v16H4zM8 8h4m-4 4h4m6-3 3-3 2 2-3 3m-3 3 3-3"/></svg><span>Sınav hazırlığı</span></a><a href="?view=history" <?=($teacherView==='history'||$fromHistory)?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2 7M3 4v7h7m2-4v5l3 2"/></svg><span>Geçmiş sınavlar</span></a><a href="?view=results" <?=$teacherView==='results'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4v16h16M8 15v-4m5 4V7m5 8v-6"/></svg><span>Dönem sonu ve karşılaştırma</span></a><?php if($canManage):?><a href="?view=management" <?=$teacherView==='management'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M5 21V9h14v12M3 9l9-6 9 6"/></svg><span>Akademik yönetim</span></a><a href="?view=bologna" <?=$teacherView==='bologna'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5c-3-2-7-2-10-1v15c3-1 7-1 10 1 3-2 7-2 10-1V4c-3-1-7-1-10 1Zm0 0v15"/></svg><span>Bologna ve ders çıktıları</span></a><a href="?view=accounts" <?=$teacherView==='accounts'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a6 6 0 0 1 12 0v2m4-12v6m-3-3h6"/></svg><span>Kullanıcı yönetimi</span></a><a href="?view=reports" <?=in_array($teacherView,['reports','progress'],true)?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4zM8 7h8M8 12h8M8 17h5"/></svg><span>Bölüm raporları</span></a><?php endif;?><a href="?view=logs" <?=$teacherView==='logs'?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16v18H4zM8 7h8M8 12h8M8 17h5"/></svg><span>İşlem kayıtları</span></a></nav><div class="sidebar-footer"><span class="status-dot"></span> Öğretmen erişimi</div></aside><section class="panel <?=$teacherView?'embedded-panel':''?>"><?php if($teacherView):?><iframe id="teacher-content" title="<?=h($teacherViews[$teacherView]['title'])?>" src="<?=h($teacherViews[$teacherView]['url'])?>"></iframe><?php else:?><h1>Sınavlarım</h1>
<?php if($error):?><div class="alert error" data-toast="error" role="alert"><?=h($error)?></div><?php endif;?><?php if($saved):?><div class="alert success" data-toast="success" role="status">Test sınavı kaydedildi.</div><?php endif;?><?php if($selfCourseOk):?><div class="alert success" role="status"><?=h($selfCourseOk)?></div><?php endif;?><?php if($selfCourseError):?><div class="alert error" role="alert"><?=h($selfCourseError)?></div><?php endif;?>
<?php require __DIR__.'/exam-launcher.php'; ?>
<?php endif;?></section></div></main><footer>Selçuk Üniversitesi · Dijital Sınav Sistemi</footer><script src="../assets/teacher.js?v=2"></script><script src="../assets/teacher-content.js?v=10"></script></body></html>

