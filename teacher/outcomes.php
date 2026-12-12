<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once dirname(__DIR__).'/config/database.php';
require_once __DIR__.'/outcome-service.php';
require_once __DIR__.'/entry-ai-service.php';
require_once __DIR__.'/ai-review-panel.php';
require_once __DIR__.'/manual-outcome-matrix.php';
if(($_SESSION['role']??'')!=='teacher'||empty($_SESSION['account_id'])){header('Location: ../');exit;}
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$db=database();$id=(int)($_GET['exam']??0);$exam=outcomeExam($db,$id);$error=null;
// New entry workflows keep approval in the wizard and results in one report.
if($_SERVER['REQUEST_METHOD']==='GET'){
 $entry=testQuery($db,'SELECT analysis_id,ai_status FROM exam_entry_workflows WHERE exam_id=?',[$id])->get_result()->fetch_assoc();
 if($entry){$target=$entry['ai_status']==='approved'&&!empty($entry['analysis_id'])?'detailed.php?analysis='.(int)$entry['analysis_id']:'exam-entry.php?exam='.$id.'&step=5';header('Location: '.$target);exit;}
}
if($_SERVER['REQUEST_METHOD']==='GET'&&!isset($_GET['embed'])&&($_SERVER['HTTP_SEC_FETCH_DEST']??'')!=='iframe'){header('Location: ./?view=outcomes&exam='.$id);exit;}
$bound=testQuery($db,'SELECT * FROM exam_outcome_versions WHERE exam_id=?',[$id])->get_result()->fetch_assoc();
$versions=testQuery($db,'SELECT v.id,v.created_at,(SELECT COUNT(*) FROM learning_outcomes l WHERE l.version_id=v.id) outcome_count FROM bologna_versions v WHERE v.course_id=? ORDER BY v.id DESC',[$exam['course_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
$vid=(int)($bound['version_id']??$_GET['version']??($versions[0]['id']??0));
if(!$bound&&isset($_SESSION['written_ai'][$id]))$vid=(int)$_SESSION['written_ai'][$id]['version_id'];
$snapshot=$bound?json_decode($bound['snapshot_json'],true,512,JSON_THROW_ON_ERROR):null;
$outcomes=$snapshot['outcomes']??($_SESSION['written_ai'][$id]['snapshot']['outcomes']??null);
if($outcomes===null)$outcomes=testQuery($db,'SELECT l.id,l.code,l.description FROM learning_outcomes l JOIN bologna_versions v ON v.id=l.version_id WHERE v.id=? AND v.course_id=? ORDER BY l.id',[$vid,$exam['course_id']])->get_result()->fetch_all(MYSQLI_ASSOC);
$questions=outcomeQuestions($db,$exam);$locked=outcomeLocked($db,$exam);
if($_SERVER['REQUEST_METHOD']==='POST')try {
 if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))throw new DomainException('Geçersiz istek.');
 $db->begin_transaction();$exam=outcomeExam($db,$id,true);
 $current=testQuery($db,'SELECT * FROM exam_outcome_versions WHERE exam_id=? FOR UPDATE',[$id])->get_result()->fetch_assoc();
 if((int)($_POST['revision']??-1)!==(int)($current['revision']??0))throw new DomainException('Başka bir kayıt yapıldı. Sayfayı yenile.');
 if(outcomeLocked($db,$exam))throw new DomainException('Not/analiz içeren veya kapalı sınavda eşleştirme değiştirilemez.');
 if(!$outcomes||!$questions)throw new DomainException('Önce dersin öğrenme çıktılarını ve sınav sorularını oluştur.');
 if(!$current){$v=testQuery($db,'SELECT * FROM bologna_versions WHERE id=? AND course_id=?',[$vid,$exam['course_id']])->get_result()->fetch_assoc();if(!$v)throw new DomainException('Bu sürüm derse ait değil.');$snapshot=['version'=>$v,'outcomes'=>$outcomes];if(($_POST['mapping_mode']??'')==='api'&&isset($_SESSION['written_ai'][$id]))$snapshot['ai_provenance']=entryAiProvenance($_SESSION['written_ai'][$id]);}
 if(in_array($exam['format'],['written','mixed'],true)){
  if(($_POST['confirm']??'')!=='yes')throw new DomainException('Eşleştirmeleri kontrol edip onayla.');
  $matrix=$_POST['outcome_matrix']??null;if(!is_array($matrix))throw new DomainException('Her soru için en az bir öğrenme çıktısı seç.');
  $rows=manualOutcomeMatrixLinks($matrix,$outcomes,count($questions));
  if(($_POST['mapping_mode']??'')==='api'&&!empty($_SESSION['written_ai'][$id])){
   $proposal=entryAiMatrixReview($_SESSION['written_ai'][$id],$matrix,count($questions),$outcomes);
   $rows=entryAiLinks(entryAiReviewedQuestions($proposal,count($questions),$outcomes));
  }
 }else{
  $input=json_decode((string)($_POST['mapping']??''),true,512,JSON_THROW_ON_ERROR);if(!is_array($input))throw new DomainException('Eşleştirme verisi geçersiz.');
  $rows=outcomeLinks($input,outcomeQuestions($db,$exam),$outcomes);
 }
 $before=testQuery($db,'SELECT * FROM question_outcome_links WHERE exam_id=? ORDER BY question_number,outcome_id',[$id])->get_result()->fetch_all(MYSQLI_ASSOC);
 if(!$current)testQuery($db,'INSERT INTO exam_outcome_versions(exam_id,version_id,snapshot_json,created_by) VALUES (?,?,?,?)',[$id,$vid,json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$_SESSION['account_id']]);
 else testQuery($db,'UPDATE exam_outcome_versions SET revision=revision+1 WHERE exam_id=?',[$id]);
 testQuery($db,'DELETE FROM question_outcome_links WHERE exam_id=?',[$id]);
 foreach($rows as $r)testQuery($db,'INSERT INTO question_outcome_links VALUES (?,?,?,?,?)',[$id,$r['question'],$r['outcome'],$r['basis'],$r['type']]);
 testQuery($db,'INSERT INTO audit_log(actor_id,action,entity_type,entity_id,before_json,after_json,reason) VALUES (?,?,?,?,?,?,?)',[$_SESSION['account_id'],'question_outcomes','exam',$id,json_encode($before),json_encode(['version'=>$vid,'links'=>$rows]),'Soru–çıktı puan payları kaydedildi; çıktı sürümü sabitlendi.']);
 $db->commit();header('Location: detailed.php?exam='.$id);exit;
}catch(DomainException|JsonException $e){$db->rollback();$error=$e->getMessage();}catch(mysqli_sql_exception $e){$db->rollback();appErrorLog($e->getMessage());$error='Eşleştirme kaydedilemedi.';}
$links=testQuery($db,'SELECT * FROM question_outcome_links WHERE exam_id=?',[$id])->get_result()->fetch_all(MYSQLI_ASSOC);$values=[];foreach($links as $r)$values[$r['question_number']][$r['outcome_id']]=$r;

$aiProposal=$exam['format']!=='test'&&!$bound?($_SESSION['written_ai'][$id]??null):null;
foreach($aiProposal['questions']??[] as $suggestion){
 if(!in_array($suggestion['review_status']??'pending',['accepted','edited'],true))continue;
 foreach($suggestion['relations']??[] as $relation)$values[$suggestion['number']][$relation['outcome_id']]=['share_basis'=>$relation['share_percent']*100,'relation_type'=>$relation['relation_type']];
}
?>
<!doctype html><html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Soru–çıktı eşleştirme</title><link rel="stylesheet" href="../assets/dean.css"><link rel="stylesheet" href="../assets/teacher.css"><link rel="stylesheet" href="../assets/outcomes.css?v=2"><script src="/bmu/assets/form-validation.js?v=4" defer></script><link rel="stylesheet" href="../assets/teacher-workspace.css?v=1"><link rel="stylesheet" href="../assets/structured-workspace.css?v=2"><link rel="stylesheet" href="../assets/manual-outcomes.css?v=5"><link rel="stylesheet" href="../assets/ai-review-panel.css?v=2"></head><body class="teacher-screen <?=in_array($exam['format'],['written','mixed'],true)?'entry-page':''?>"><header><a href="history.php">← Sınavlar</a><a href="<?=$exam['format']==='test'?'upload':'questions'?>.php?exam=<?=$id?>">Sınava dön →</a></header><main><section class="panel"><h1>Sınav kâğıdı ve öğrenme çıktıları</h1><?php if($exam['format']!=='test'){require_once __DIR__.'/structured-steps.php';structuredSteps($exam,'outcomes');}?><p><?=h($exam['code'].' · '.$exam['name'].' · '.$exam['academic_year'])?></p>
<?php if($error):?><div class="alert error" data-toast="error" role="alert"><?=h($error)?></div><?php endif;?><?php if(isset($_GET['saved'])):?><div class="alert success" data-toast="success">Eşleştirme kaydedildi. Çıktı sürümü bu sınav için sabitlendi.</div><?php endif;?>
<?php if(!in_array($exam['format'],['written','mixed'],true)):?><details class="outcome-version-settings"><summary>Ders çıktısı sürümü</summary><?php if($bound):?><div class="alert">Sabit sürüm #<?=$vid?> · Sonraki Bologna değişiklikleri bu sınavın çıktılarını değiştirmez.</div><?php else:?><form method="get"><input type="hidden" name="exam" value="<?=$id?>"><label for="version">Dersin çıktı sürümü</label><select id="version" name="version"><?php foreach($versions as $v):?><option value="<?=$v['id']?>" <?=$vid===(int)$v['id']?'selected':''?>>#<?=$v['id']?> · <?=h($v['created_at'])?> · <?=$v['outcome_count']?> çıktı</option><?php endforeach;?></select><button>Sürümü göster</button></form><?php endif;?></details><?php endif;?>

<?php if($locked):?><div class="alert">Not/analiz bulunan veya kapalı sınavlarda bu ekran yalnızca görüntülenebilir.</div><?php endif;?>
<?php if(!$outcomes||!$questions):?><div class="alert">Bu sürümde çıktı veya sınavda soru yok. Önce akademik yönetimde dersin öğrenme çıktılarını, sınavda soruları oluştur.</div><?php else:?>
<?php if(in_array($exam['format'],['written','mixed'],true)){require __DIR__.'/written-outcome-matrix.php';exit;}?>
<?php if($exam['format']!=='test'&&!$locked):?><?php if(!empty($_SESSION['written_ai_error'])):?><div class="alert error"><?=h($_SESSION['written_ai_error'])?></div><?php unset($_SESSION['written_ai_error']);endif;?><div class="outcome-paper-layout"><section class="outcome-paper-panel"><h2>Sınav kâğıdı</h2><div><form method="post" enctype="multipart/form-data" action="written-ai.php?exam=<?=$id?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="document"><label>Sınav kâğıdı · PDF / Word · En fazla 2 MB<input type="file" name="document" accept=".pdf,.docx" required></label><button class="save">Sınav kâğıdını kaydet</button></form><?php $savedDocument=testQuery($db,'SELECT id,original_name FROM question_documents WHERE exam_id=? ORDER BY id DESC LIMIT 1',[$id])->get_result()->fetch_assoc();if($savedDocument):?><p class="saved-question-document">✓ Kaydedilen sınav kâğıdı: <a href="question-files.php?exam=<?=$id?>&amp;download=<?=(int)$savedDocument['id']?>"><?=h($savedDocument['original_name'])?></a></p><?php endif;?><form method="post" action="written-ai.php?exam=<?=$id?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="ai"><label class="entry-check"><input type="checkbox" name="ai_consent" value="yes" required> Sınav kâğıdını kişisel bilgiler açısından kontrol ettim; Gemini aktarımını onaylıyorum.</label><button class="save" onclick="this.textContent='Sorular eşleştiriliyor…'">API ile soruları eşleştir</button></form><p>Dosya yüklemeden aşağıdaki alanlardan elle eşleştirebilirsin. API önerileri de ancak aşağıdan kaydettiğinde onaylanır.</p></div></section><?php endif;?><section class="outcome-bologna-panel"><h2>Bologna öğrenme çıktıları</h2><p class="outcome-version-label">Ders sürümü #<?=$vid?></p><dl><?php foreach($outcomes as $o):?><dt><?=h($o['code'])?></dt><dd><?=h($o['description'])?></dd><?php endforeach;?></dl></section><?php if($exam['format']!=='test'&&!$locked):?></div><?php endif;?>
<?php if($aiProposal):?><section class="outcome-ai-suggestions" id="ai-review"><h2>API eşleştirme önerileri</h2><p>Önerileri gözden geçir; uygun olanları topluca kabul edebilir, istediğini ayrıca düzenleyebilirsin. Yalnızca kabul edilen ve düzenlenen öneriler aşağıdaki eşleştirme alanlarına aktarılır.</p>
<?php aiReviewPanel($aiProposal,$outcomes,'review',static function():void{echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';},$locked,'written-ai.php?exam='.$id);?></section><?php endif;?>
<form method="post" id="outcome-form"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="revision" value="<?=(int)($bound['revision']??0)?>"><input type="hidden" name="mapping" id="mapping"><div id="mapping-status" role="status" aria-live="polite"></div>

<h2>Soruları öğrenme çıktılarıyla eşleştir</h2><p>Her soru için ilgili öğrenme çıktısını seç.</p><div class="manual-outcome-list"><?php foreach($questions as $q):$n=(int)$q['question_number'];$selectedOutcome=0;foreach(($values[$n]??[]) as $oid=>$relation)if($relation['relation_type']==='primary')$selectedOutcome=(int)$oid;?><fieldset class="outcome-question manual-outcome-row" data-question="<?=$n?>" <?=$locked?'disabled':''?>><legend>Soru <?=$n?></legend><label>Öğrenme çıktısı<select class="manual-outcome-select"><option value="">Çıktı seç</option><?php foreach($outcomes as $o):?><option value="<?=$o['id']?>" <?=$selectedOutcome===(int)$o['id']?'selected':''?>><?=h($o['code'].' · '.$o['description'])?></option><?php endforeach;?></select></label><div hidden><?php foreach($outcomes as $o):$r=$values[$n][$o['id']]??null;?><div class="outcome-cell" data-outcome="<?=$o['id']?>"><input class="outcome-share" value="<?=$r?$r['share_basis']/100:''?>"><select class="outcome-type"><option value="primary" <?=$r&&$r['relation_type']==='primary'?'selected':''?>>Birincil</option><option value="secondary" <?=$r&&$r['relation_type']==='secondary'?'selected':''?>>İkincil</option></select></div><?php endforeach;?></div><p class="outcome-total"></p></fieldset><?php endforeach;?></div><script>document.querySelectorAll('.manual-outcome-select').forEach(select=>select.addEventListener('change',()=>{const row=select.closest('.outcome-question');row.querySelectorAll('.outcome-cell').forEach(cell=>{cell.querySelector('.outcome-share').value=cell.dataset.outcome===select.value?'100':'';cell.querySelector('.outcome-type').value=cell.dataset.outcome===select.value?'primary':'secondary';});row.querySelector('.outcome-share')?.dispatchEvent(new Event('input',{bubbles:true}));}));</script><style>.manual-outcome-list{border-top:2px solid #e2b822}.manual-outcome-row{border:0!important;border-bottom:1px solid #e5decc!important;border-radius:0!important;padding:18px!important;margin:0!important;background:white!important}.manual-outcome-row legend{font:600 14px "Segoe UI",Arial;color:#69572d;padding:10px 0}.manual-outcome-row label{display:block;font-size:12px;color:#91805d}.manual-outcome-row select{width:100%;margin-top:8px;height:46px;border:1px solid #ded5c0;border-radius:0;background:white;font-size:13px;color:#554c39}.manual-outcome-row [hidden]{display:none!important}</style>
<?php if(!$locked):?><button class="save">Eşleştirmeleri onayla ve analize geç</button><?php endif;?></form><?php endif;?></section></main><script src="../assets/outcomes.js"></script></body></html>
