<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/test-functions.php';
require_once __DIR__.'/test-analysis-service.php';
require_once __DIR__.'/workflow.php';
require_once dirname(__DIR__).'/config/optical-template.php';
if(($_SESSION['role']??null)!=='teacher'||empty($_SESSION['account_id'])){header('Location: ../');exit;}
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$examId=(int)($_GET['exam']??$_POST['exam_id']??0);$error=null;
$excelRoster=$_SESSION['excel_rosters'][$examId]??null;
if($excelRoster&&($excelRoster['owner']!==(int)$_SESSION['account_id']||time()-$excelRoster['time']>3600))$excelRoster=null;
try{
 $db=database();
 $exam=testQuery($db,"SELECT e.id,e.offering_id,o.term_id,e.exam_type,e.status,o.status offering_status,tm.status term_status,o.teacher_id,c.name,c.code,t.academic_year,t.semester,s.question_count,s.double_policy FROM exams e JOIN course_offerings o ON o.id=e.offering_id JOIN courses c ON c.id=o.course_id JOIN academic_terms t ON t.id=o.term_id JOIN offering_term_status tm ON tm.offering_id=o.id JOIN test_exam_settings s ON s.exam_id=e.id JOIN account_course_access aca ON aca.offering_id=o.id JOIN user_accounts a ON a.id=aca.account_id AND a.role='teacher' WHERE e.id=? AND a.id=? AND e.format='test'",[$examId,$_SESSION['account_id']])->get_result()->fetch_assoc();
 if(!$exam){http_response_code(404);exit('Test sınavı bulunamadı veya erişim yetkin yok.');}
 $keyRow=testQuery($db,'SELECT answers_json FROM test_answer_keys WHERE exam_id=?',[$examId])->get_result()->fetch_assoc();
 $key=$keyRow?json_decode($keyRow['answers_json'],true,512,JSON_THROW_ON_ERROR):null;
 $activeCancellation=testQuery($db,'SELECT cancelled_json,policy FROM test_cancellation_settings WHERE exam_id=?',[$examId])->get_result()->fetch_assoc();
 $step=$key?'files':'key';
 if(($_GET['step']??'')==='key')$step='key';
 if($_SERVER['REQUEST_METHOD']==='POST')$step=($_POST['action']??'')==='key'?'key':($key?'files':'key');
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))throw new DomainException('Geçersiz istek. Sayfayı yenile.');
  if($exam['offering_status']!=='active'||$exam['term_status']!=='open')throw new DomainException('Kapalı/arşivlenmiş dönemde dosya yüklenemez.');
  if(($_POST['action']??'')==='key_preview'){
   $file=testUpload('key_file');$templateId=(int)($_POST['optical_template']??0);
   if(!$templateId)throw new DomainException('Anahtar satırı için optik şablon seç.');
   $template=activeOpticalTemplate($db,(int)$exam['offering_id'],$templateId);
   $preview=opticalKeyRows($file['text'],(int)$exam['question_count'],json_decode($template['config_json'],true,512,JSON_THROW_ON_ERROR));
   $_SESSION['optical_key_preview'][$examId]=['key'=>$preview,'template'=>$templateId,'token'=>bin2hex(random_bytes(20)),'time'=>time(),'owner'=>(int)$_SESSION['account_id']];
   header('Location: ./upload.php?exam='.$examId.'&step=key#optical-key-preview');exit;
  }
  if(($_POST['action']??'')==='key_confirm'){
   $pending=$_SESSION['optical_key_preview'][$examId]??null;
   if(!$pending||$pending['owner']!==(int)$_SESSION['account_id']||time()-$pending['time']>3600||!hash_equals($pending['token'],(string)($_POST['token']??'')))throw new DomainException('Anahtar önizlemesi geçersiz veya süresi doldu. Dosyayı tekrar kontrol et.');
   activeOpticalTemplate($db,(int)$exam['offering_id'],(int)$pending['template']);
   $_POST['answer_key']=implode(';',$pending['key']);$_POST['action']='key';$_POST['next']='files';unset($_SESSION['optical_key_preview'][$examId]);$step='key';
  }
  if(($_POST['action']??'')==='key'){
   if(isset($_POST['key_payload']) && is_string($_POST['key_payload']) && $_POST['key_payload']!==''){$_POST['answers']=json_decode($_POST['key_payload'],true);if(!is_array($_POST['answers']))throw new DomainException('Cevap anahtarı verisi geçersiz.');}
   if(isset($_POST['answers']) && is_array($_POST['answers'])) {
    $entries=[];for($i=0;$i<(int)$exam['question_count'];$i++)$entries[]=acceptedChoices($_POST['answers'][$i]??[]);
    $_POST['answer_key']=implode(';',$entries);
   }   if(!is_string($_POST['answer_key']??null))throw new DomainException('Cevap anahtarını gir.');
   $newKey=testKey($_POST['answer_key'],(int)$exam['question_count']);
   $json=json_encode($newKey,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   $db->begin_transaction();
   try{
   $oldKey=testQuery($db,'SELECT answers_json FROM test_answer_keys WHERE exam_id=? FOR UPDATE',[$examId])->get_result()->fetch_assoc();
   testQuery($db,'INSERT INTO test_answer_keys(exam_id,answers_json) VALUES (?,?) ON DUPLICATE KEY UPDATE answers_json=VALUES(answers_json)',[$examId,$json]);
   testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[(int)$_SESSION['account_id'],'answer_key_saved','exam',$examId,$oldKey['answers_json']??null,$json,'Öğretmen cevap anahtarını kaydetti.']);
   $db->commit();
   }catch(Throwable $e){$db->rollback();throw $e;}
   if(($_POST['next']??'')==='booklets'){header('Location: ./booklets.php?exam='.$examId);exit;}
   header('Location: ./upload.php?exam='.$examId.'&step=files');exit;
  }
  if(($_POST['action']??'')!=='analyse'||!$key)throw new DomainException('Önce cevap anahtarını kaydet.');
  $doublePolicy=$_POST['double_policy']??'zero';if(!is_string($doublePolicy)||!in_array($doublePolicy,['zero','review'],true))throw new DomainException('Çift işaret kuralı geçersiz.');
  $answerFile=testUpload('answers');
  if(($_POST['roster_mode']??'txt')==='excel'){
   if(!$excelRoster)throw new DomainException('Excel listesi bulunamadı veya süresi doldu. Listeyi tekrar önizleyip onayla.');
   $roster=$excelRoster['roster'];$rosterFile=['name'=>$excelRoster['name']];
  }else{$rosterFile=testUpload('roster');$roster=testRoster($rosterFile['text']);}
  $template=null;$templateId=(int)($_POST['optical_template']??0);
  if($templateId){$template=activeOpticalTemplate($db,(int)$exam['offering_id'],$templateId);}
  $config=$template?json_decode($template['config_json'],true,512,JSON_THROW_ON_ERROR):null;
  if($config&&($config['key_marker']??'')!==''){
   $fileKey=opticalKeyRows($answerFile['text'],(int)$exam['question_count'],$config);
   if($fileKey!==$key)throw new DomainException('Optik dosyadaki anahtar onaylı cevap anahtarıyla çelişiyor. Anahtarı önizleyip yeniden onayla.');
  }
  $rows=$template?opticalAnswers($answerFile['text'],(int)$exam['question_count'],$config):testAnswers($answerFile['text'],(int)$exam['question_count']);
  $analysisId=createTestAnalysis($db,$exam,$key,$roster,$rows,$answerFile['name'],$rosterFile['name'],$doublePolicy,$templateId,(int)$_SESSION['account_id']);
  header('Location: ./analysis.php?id='.$analysisId);exit;
 }
 $history=testQuery($db,'SELECT id,created_at,answer_filename FROM test_analyses WHERE exam_id=? ORDER BY id DESC LIMIT 10',[$examId])->get_result()->fetch_all(MYSQLI_ASSOC);
}catch(DomainException $e){$error=$e->getMessage();$history=[];}catch(mysqli_sql_exception $e){appErrorLog($e->getMessage());http_response_code(503);exit('Dosya hizmetine ulaşılamıyor.');}
$types=examTypes();
$saved=!empty($_SESSION['exam_saved']);unset($_SESSION['exam_saved']);
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Test dosyaları · Öğretmen</title><link rel="stylesheet" href="../assets/dean.css"><link rel="stylesheet" href="../assets/teacher.css?v=6"><script src="/bmu/assets/form-validation.js?v=4" defer></script><link rel="stylesheet" href="../assets/teacher-workspace.css?v=1"></head><body class="teacher-screen"><p style="margin:20px"><a href="outcomes.php?exam=<?=$examId?>">Soru–çıktı eşleştirme →</a></p>
<header><a class="brand" href="./"><img src="../assets/selcuk-logo.png" alt="Selçuk Üniversitesi logosu"><div><strong>SELÇUK ÜNİVERSİTESİ</strong><small>Öğretmen sınav sistemi</small></div></a><a href="./?course=<?=(int)$exam['offering_id']?>&amp;type=<?=h($exam['exam_type'])?>">← Sınav hazırlığı</a></header>
<main><div class="page-title">CEVAP ANAHTARI / DOSYA YÜKLEME</div><section class="panel"><h1><?=h($exam['name'].' · '.$types[$exam['exam_type']])?></h1><p><a class="continue" href="question-files.php?exam=<?=$examId?>">PDF / Word soru dosyası yükle →</a></p><p><?=h($exam['academic_year'])?> · <?=(int)$exam['question_count']?> soru · Her soru eşit puan · Yanlışlar doğruyu götürmez.</p>
<?php if($error):?><div class="alert error" data-toast="error" role="alert"><?=h($error)?></div><?php endif;?>
<?php if($saved):?><div class="alert success" role="status">Sınav kaydedildi. Şimdi aşağıdan cevap anahtarını gir.</div><?php endif;?>
<?php examSteps($step,(int)$exam['offering_id'],$exam['exam_type'],$examId); ?>
<div class="selection-summary"><strong><?=h($exam['name'].' · '.$types[$exam['exam_type']])?></strong><span><?=(int)$exam['question_count']?> soru</span><a href="history.php">Geçmiş sınavlar</a></div>
<?php if($step==='key'): ?>
<h2>Cevap anahtarını oluştur</h2><div class="alert"><strong>Birden fazla kitapçık mı kullanacaksın?</strong><p>Burada A kitapçığının anahtarını tamamla. Alttaki “A anahtarını kaydet ve B/C/D kitapçığı ekle” düğmesiyle diğer kitapçıkların cevaplarını ve soru sıralarını tanımlayabilirsin.</p></div><p>Her sorunun doğru şıklarını seç. Aynı soruda birden fazla şık kabul edilebilir. Tüm soruları tamamlayınca dosya yüklemeye geçebilirsin.</p>
<?php $values = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : ($key ?? []); ?>
<details class="optical-key-import" id="optical-key-preview" <?=!empty($_SESSION['optical_key_preview'][$examId])?'open':''?>><summary>Optik dosyadaki anahtar satırını kullan</summary><p>Şablonda tanımlı anahtar satırını dosyadan oku. Puanlama öncesinde cevapları burada onaylaman gerekir.</p><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="key_preview"><label>Optik şablon<select name="optical_template" required><option value="">Şablon seç</option><?php foreach(activeOpticalTemplates($db,(int)$exam['offering_id']) as $tpl):$cfg=json_decode($tpl['config_json'],true);if(($cfg['key_marker']??'')==='')continue;?><option value="<?=$tpl['id']?>"><?=h($tpl['name'])?> · <?=$cfg['key_marker']?></option><?php endforeach;?></select></label><label>Öğrenci cevapları TXT<input type="file" name="key_file" accept=".txt,text/plain" required></label><button type="submit">Anahtarı önizle</button></form><?php $pendingKey=$_SESSION['optical_key_preview'][$examId]??null;if($pendingKey&&$pendingKey['owner']===(int)$_SESSION['account_id']&&time()-$pendingKey['time']<=3600):?><div class="alert"><strong>Dosyadan okunan anahtar:</strong><p><?=h(implode(' · ',$pendingKey['key']))?></p><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="key_confirm"><input type="hidden" name="token" value="<?=h($pendingKey['token'])?>"><button type="submit">Bu anahtarı onayla ve kaydet</button></form></div><?php endif;?></details><form method="post" id="key-form" class="key-form"><input type="hidden" name="key_payload" id="key-payload" value=""><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="key">
<div class="key-progress"><strong id="key-count" aria-live="polite">Cevaplar yükleniyor</strong><span>Toplam <?=(int)$exam['question_count']?> soru · Her soruya en az bir doğru şık</span><progress id="key-progress" max="<?=(int)$exam['question_count']?>" value="0"></progress></div>
<div class="answer-grid">
<?php for($i=0;$i<(int)$exam['question_count'];$i++): ?><fieldset class="question-card"><legend>Soru <?=$i+1?></legend><div class="answer-options"><?php foreach(['A','B','C','D','E'] as $choice): ?><label><input type="checkbox" name="answers[<?=$i?>][]" value="<?=$choice?>" <?=in_array($choice,is_array($values[$i]??null)?$values[$i]:explode('|',$values[$i]??''),true)?'checked':''?>><span><?=$choice?></span></label><?php endforeach; ?></div></fieldset><?php endfor; ?>
</div>
<details class="paste-key"><summary>Hazır cevap anahtarını toplu yapıştır</summary><p>A/C;B;C;D;E biçimindeki anahtarını yapıştır (A/C: A veya C doğru), sonra sorulara uygula.</p><textarea id="paste-key" rows="3" placeholder="A;B;C;D;E"></textarea><button type="button" id="apply-key" class="continue">Sorulara uygula</button><p id="paste-status" role="status"></p></details>
<div class="wizard-actions"><a href="./?course=<?=(int)$exam['offering_id']?>&amp;type=<?=h($exam['exam_type'])?>">← Sınav ayarları</a><button class="continue" name="next" value="booklets">A anahtarını kaydet ve B/C/D kitapçığı ekle →</button><button class="save" name="next" value="files">Tek kitapçık: kaydet ve dosyalara geç →</button></div></form><script src="../assets/answer-key.js?v=2"></script><?php else: ?>
<h2>Öğrenci dosyalarını yükle</h2><p><a class="continue" href="booklets.php?exam=<?=$examId?>">A/B/C/D kitapçıklarını ve soru sıralarını ayarla →</a></p><?php if($activeCancellation && json_decode($activeCancellation['cancelled_json'],true)):?><div class="alert">Bu sınavın iptal soruları: <?=h(implode(', ',json_decode($activeCancellation['cancelled_json'],true)))?> · <?=$activeCancellation['policy']==='full'?'İptal sorulara tam puan':'Kalan sorular 100’e ölçeklenecek'?>. Yeni analiz bu ayarlarla hesaplanır.</div><?php endif;?><p>Cevap anahtarı hazır. Öğrenci cevaplarını TXT, sınıf listesini TXT veya Excel olarak kullan.</p>
<?php if ((int)$exam['question_count'] === 5): ?><div class="alert">Örnek dosyalar: <a href="../database/examples/test-5-ogrenci-cevaplari.txt" download>Öğrenci cevapları</a> · <a href="../database/examples/test-5-sinif-listesi.txt" download>Sınıf listesi</a></div><?php endif; ?>
<?php if ((int)$exam['question_count'] === 20): ?><div class="alert">Örnek dosyalar: <a href="../database/examples/ogrenci-cevaplari-20-soru.txt" download>Öğrenci cevapları</a> · <a href="../database/examples/sinif-listesi-20-soru.txt" download>Sınıf listesi</a></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="analyse"><label for="double-policy">Çift işaretli cevap kuralı</label><select id="double-policy" name="double_policy"><option value="zero" <?=$exam['double_policy']==='zero'?'selected':''?>>Çift işaretlere 0 puan ver</option><option value="review" <?=$exam['double_policy']==='review'?'selected':''?>>İncelemeye bırak; düzeltilmeden yayınlama</option></select><small>Çift işaret için A/C, AC veya * kullan. Doğru anahtarda A ve C kabul edilse de öğrencinin A/C işaretlemesi tek cevap sayılmaz.</small><label for="optical-template">Optik dosya şablonu</label><select id="optical-template" name="optical_template"><option value="0">Standart numara;isim;[kitapçık;]cevaplar</option><?php foreach(activeOpticalTemplates($db,(int)$exam['offering_id']) as $tpl):?><option value="<?=(int)$tpl['id']?>" <?=((int)($_POST['optical_template']??0)===(int)$tpl['id'])?'selected':''?>><?=h($tpl['name'])?> · sürüm #<?=(int)$tpl['id']?></option><?php endforeach;?></select><label for="answers">Öğrenci cevapları TXT</label><input type="file" id="answers" name="answers" accept=".txt,text/plain" required><small>Tek anahtar: numara;isim;cevap1;cevap2;...<br>Kitapçıklı: numara;isim;kitapcik;cevap1;cevap2;...<br>Boş cevap için boş sütun veya - kullan.</small><div class="exam-section"><label>Sınıf listesi</label><p><a class="continue" href="roster-excel.php?exam=<?=$examId?>">Excel (.xlsx) yükle ve sütunları seç →</a></p>
<?php if($excelRoster):?><div class="alert success">Onaylı Excel: <?=h($excelRoster['name'])?> · <?=h($excelRoster['sheet'])?> · <?=count($excelRoster['roster'])?> öğrenci</div><label for="roster-mode">Kullanılacak liste<select name="roster_mode" id="roster-mode"><option value="excel">Onayladığım Excel listesi</option><option value="txt">Yeni TXT listesi</option></select></label><?php else:?><input type="hidden" name="roster_mode" value="txt"><?php endif;?>
<label for="roster">Alternatif: sınıf listesi TXT</label><input type="file" id="roster" name="roster" accept=".txt,text/plain" <?=$excelRoster?'':'required'?>><small>numara;isim · UTF-8 · En fazla 2 MB ve 2000 öğrenci.<br>Excel seçiliyse TXT yüklemek gerekmez. Liste bu oturumda 1 saat saklanır.</small></div><div class="wizard-actions"><a href="upload.php?exam=<?=$examId?>&amp;step=key">← Cevap anahtarı</a><button class="save">Karşılaştır ve analize geç →</button></div></form>
<?php endif; ?></section></main><script>const mode=document.querySelector("#roster-mode"),file=document.querySelector("#roster");if(mode&&file){const sync=()=>{file.required=mode.value==="txt";file.disabled=mode.value==="excel";};mode.addEventListener("change",sync);sync();}</script></body></html>
