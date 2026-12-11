<?php
declare(strict_types=1);
http_response_code(404);
exit('Sayfa bulunamadı.');

require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/question-bank-service.php';
require_once __DIR__.'/workflow.php';
if(($_SESSION['role']??'')!=='teacher'||empty($_SESSION['account_id'])){header('Location: ../');exit;}
if($_SERVER['REQUEST_METHOD']==='GET'&&!isset($_GET['embed'])&&($_SERVER['HTTP_SEC_FETCH_DEST']??'')!=='iframe'){header('Location: ./?view=bank&course='.(int)($_GET['course']??0));exit;}
function bankH($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$db=database();$actor=(int)$_SESSION['account_id'];$error='';$notice='';
$courses=testQuery($db,'SELECT DISTINCT c.id,c.code,c.name FROM courses c JOIN course_offerings o ON o.course_id=c.id JOIN account_course_access a ON a.offering_id=o.id WHERE a.account_id=? ORDER BY c.code',[$actor])->get_result()->fetch_all(MYSQLI_ASSOC);
$courseId=(int)($_POST['course_id']??$_GET['course']??0);if($courseId<1)$courseId=(int)($courses[0]['id']??0);$course=null;foreach($courses as $row)if((int)$row['id']===$courseId)$course=$row;
if(!$course){http_response_code(404);exit('Erişilebilir ders bulunamadı.');}
$slots=bankQuestionSlots($db,$courseId,$actor);$slotMap=[];foreach($slots as $slot)$slotMap[$slot['exam_id'].':'.$slot['question_number']]=$slot;
if($_SERVER['REQUEST_METHOD']==='POST')try{
 if(!is_string($_POST['csrf']??null)||!hash_equals((string)($_SESSION['csrf']??''),$_POST['csrf']))throw new DomainException('Geçersiz istek.');
 $key=(string)($_POST['slot']??'');$slot=$slotMap[$key]??null;if(!$slot)throw new DomainException('Bu dersin geçerli bir sınav sorusunu seç.');
 if($slot['item_id']!==null)throw new DomainException('Bu soru zaten bankadaki bir soruyla ilişkilendirilmiş.');
 $db->begin_transaction();
 try{
  if(($_POST['action']??'')==='create'){
   $title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));
   if($title===''||mb_strlen($title)>190||$body===''||mb_strlen($body)>5000)throw new DomainException('Soru başlığı ve metni gerekli; başlık en fazla 190, metin en fazla 5000 karakter olabilir.');
   if(bankContainsStudentIdentity($db,$title.' '.$body))throw new DomainException('Soru metninde öğrenci kimliği veya e-posta var. Kişisel bilgiyi kaldır.');
   testQuery($db,'INSERT INTO question_bank_items(course_id,title,body,question_type,created_by) VALUES (?,?,?,?,?)',[$courseId,$title,$body,$slot['question_type'],$actor]);$itemId=$db->insert_id;
  }elseif(($_POST['action']??'')==='reuse'){
   $itemId=(int)($_POST['item_id']??0);$item=testQuery($db,'SELECT id,question_type FROM question_bank_items WHERE id=? AND course_id=?',[$itemId,$courseId])->get_result()->fetch_assoc();
   if(!$item||$item['question_type']!==$slot['question_type'])throw new DomainException('Aynı dersten ve aynı türden bir banka sorusu seç.');
  }else throw new DomainException('Geçersiz işlem.');
  if(!testQuery($db,'SELECT 1 FROM course_offerings o JOIN account_course_access a ON a.offering_id=o.id AND a.account_id=? WHERE o.id=(SELECT offering_id FROM exams WHERE id=?) AND o.course_id=?',[$actor,$slot['exam_id'],$courseId])->get_result()->num_rows)throw new DomainException('Ders erişimi değişmiş. Sayfayı yenile.');
  testQuery($db,'INSERT INTO question_bank_uses(item_id,exam_id,question_number,linked_by) VALUES (?,?,?,?)',[$itemId,$slot['exam_id'],$slot['question_number'],$actor]);
  testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[$actor,($_POST['action']==='create'?'question_bank_create':'question_bank_link'),'question_bank_item',$itemId,null,json_encode(['course_id'=>$courseId,'exam_id'=>(int)$slot['exam_id'],'question_number'=>(int)$slot['question_number']],JSON_THROW_ON_ERROR),'Öğretmen soru bankası ilişkisini kaydetti.']);
  $db->commit();header('Location: ./?view=bank&course='.$courseId.'&saved=1');exit;
 }catch(Throwable $e){$db->rollback();throw $e;}
}catch(DomainException $e){$error=$e->getMessage();}catch(mysqli_sql_exception $e){$error='Bu soru zaten ilişkilendirilmiş olabilir. Sayfayı yenileyip tekrar dene.';}
if(isset($_GET['saved']))$notice='Soru banka geçmişine bağlandı.';
$items=testQuery($db,'SELECT id,title,body,question_type,created_at FROM question_bank_items WHERE course_id=? ORDER BY id DESC',[$courseId])->get_result()->fetch_all(MYSQLI_ASSOC);
$available=array_values(array_filter($slots,fn($s)=>$s['item_id']===null));$types=examTypes();
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Soru bankası</title><link rel="stylesheet" href="../assets/dean.css"><link rel="stylesheet" href="../assets/teacher.css"><link rel="stylesheet" href="../assets/question-bank.css?v=3"></head><body class="teacher-screen bank-screen"><main class="bank-main">
<div class="bank-heading"><div><h1>Soru bankası</h1><p>Aynı sorunun dönemlere göre yayımlanmış başarı geçmişi</p></div><a href="./">Sınav hazırlığına dön</a></div>
<form method="get" action="./" target="_parent" class="bank-course"><input type="hidden" name="view" value="bank"><label for="bank-course">Ders</label><select id="bank-course" name="course" onchange="this.form.submit()"><?php foreach($courses as $c):?><option value="<?=(int)$c['id']?>" <?=(int)$c['id']===$courseId?'selected':''?>><?=bankH($c['code'].' · '.$c['name'])?></option><?php endforeach;?></select></form>
<?php if($error):?><div class="bank-message bank-error" role="alert"><?=bankH($error)?></div><?php endif;?><?php if($notice):?><div class="bank-message" role="status"><?=bankH($notice)?></div><?php endif;?>
<div class="bank-actions"><details><summary>Yeni soruyu bankaya ekle</summary><form method="post"><input type="hidden" name="csrf" value="<?=bankH($_SESSION['csrf'])?>"><input type="hidden" name="course_id" value="<?=$courseId?>"><input type="hidden" name="action" value="create"><label>İlk kullanıldığı sınav sorusu<select name="slot" required><option value="">Soru seç</option><?php foreach($available as $s):?><option value="<?=bankH($s['exam_id'].':'.$s['question_number'])?>"><?=bankH($s['academic_year'].' · '.($types[$s['exam_type']]??$s['exam_type']).' · S'.$s['question_number'].' · '.($s['question_type']==='test'?'Test':'Klasik'))?></option><?php endforeach;?></select></label><label>Kısa başlık<input name="title" maxlength="190" required placeholder="Örn. Proje risklerini belirleme"></label><label>Soru metni<textarea name="body" maxlength="5000" rows="3" required placeholder="Aynı soruyu sonraki sınavlarda tanıyabilmek için metnini yaz"></textarea></label><button type="submit">Bankaya ekle</button></form></details>
<?php if($items):?><details><summary>Önceki soruyu yeniden kullanılan soruya bağla</summary><form method="post"><input type="hidden" name="csrf" value="<?=bankH($_SESSION['csrf'])?>"><input type="hidden" name="course_id" value="<?=$courseId?>"><input type="hidden" name="action" value="reuse"><label>Bankadaki soru<select name="item_id" required><option value="">Soru seç</option><?php foreach($items as $item):?><option value="<?=(int)$item['id']?>"><?=bankH($item['title'].' · '.($item['question_type']==='test'?'Test':'Klasik'))?></option><?php endforeach;?></select></label><label>Yeniden kullanıldığı sınav sorusu<select name="slot" required><option value="">Soru seç</option><?php foreach($available as $s):?><option value="<?=bankH($s['exam_id'].':'.$s['question_number'])?>"><?=bankH($s['academic_year'].' · '.($types[$s['exam_type']]??$s['exam_type']).' · S'.$s['question_number'].' · '.($s['question_type']==='test'?'Test':'Klasik'))?></option><?php endforeach;?></select></label><p>Bağlanan soruların türü aynı olmalı. Soru metninin gerçekten aynı olduğunu kontrol et.</p><button type="submit">Geçmişe bağla</button></form></details><?php endif;?></div>
<?php if(!$items):?><div class="bank-empty">Bu ders için henüz banka sorusu yok. İlk soruyu ekleyince geçmiş başarı burada görünecek.</div><?php endif;?>
<div class="bank-list"><?php foreach($items as $item):$history=bankAuthorizedItemHistory($db,(int)$item['id'],$courseId,$actor);$rated=array_values(array_filter($history,fn($h)=>$h['stats']['n']>0));$totalN=array_sum(array_map(fn($h)=>$h['stats']['n'],$rated));$weighted=$totalN?array_sum(array_map(fn($h)=>$h['stats']['rate']*$h['stats']['n'],$rated))/$totalN:null;?><article class="bank-item"><div class="bank-item-head"><div><small><?=$item['question_type']==='test'?'TEST':'KLASİK'?> · #<?=(int)$item['id']?></small><h2><?=bankH($item['title'])?></h2></div><strong><?=$weighted===null?'Henüz sonuç yok':'%'.number_format($weighted,1,',','')?></strong></div><p class="bank-body"><?=nl2br(bankH($item['body']))?></p><p class="bank-summary"><?=count($history)?> sınavda kullanıldı · <?=$totalN?> yayımlanmış soru puanı<?php if(count($rated)>1):?> · Ortalama oran, öğrenci sayısına göre ağırlıklı<?php endif;?></p><div class="bank-history"><table><thead><tr><th>Dönem ve sınav</th><th>Soru</th><th>Öğrenci</th><th>Ortalama başarı</th><th>Tam / sıfır</th></tr></thead><tbody><?php foreach($history as $use):$st=$use['stats'];?><tr><td><?=bankH($use['academic_year'].' · '.($types[$use['exam_type']]??$use['exam_type']))?></td><td>S<?=(int)$use['question_number']?></td><td><?=$st['n']?></td><td><?php if($st['rate']!==null):?><div class="bank-rate"><span><?=number_format($st['rate'],1,',','')?>%</span><i style="width:<?=max(0,min(100,$st['rate']))?>%"></i></div><?php else:?><?=bankH($st['reason'])?><?php endif;?></td><td><?=$st['n']?$st['full'].' / '.$st['zero']:'—'?></td></tr><?php endforeach;?></tbody></table></div></article><?php endforeach;?></div>
</main></body></html>
