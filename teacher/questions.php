<?php
require_once __DIR__.'/structured-common.php';
if($_SERVER['REQUEST_METHOD']==='GET'&&!isset($_GET['embed'])&&($_SERVER['HTTP_SEC_FETCH_DEST']??'')!=='iframe'){
 $params=['view'=>'questions','exam'=>(int)($_GET['exam']??0)];foreach(['count','student','ok'] as $key)if(isset($_GET[$key]))$params[$key]=(int)$_GET[$key];header('Location: ./?'.http_build_query($params));exit;
}

$db=database();$id=(int)($_GET['exam']??0);$exam=structuredExam($db,$id);$error=null;
if(empty($exam['requested_question_count'])&&isset($_GET['count'])&&(int)$_GET['count']>=1&&(int)$_GET['count']<=200){$_SESSION['written_question_count'][$id]=(int)$_GET['count'];}
if(!testQuery($db,'SELECT exam_id FROM written_entry_workflows WHERE exam_id=?',[$id])->get_result()->num_rows&&!testQuery($db,'SELECT id FROM exam_results WHERE exam_id=? LIMIT 1',[$id])->get_result()->num_rows){header('Location: written-files.php?exam='.$id);exit;}
$questions=testQuery($db,'SELECT q.id,q.question_number,q.max_points,d.question_type,d.prompt,d.correct_answer FROM exam_questions q LEFT JOIN question_details d ON d.question_id=q.id WHERE q.exam_id=? ORDER BY question_number',[$id])->get_result()->fetch_all(MYSQLI_ASSOC);
$count=max(1,min(200,(int)($exam['requested_question_count']??$_SESSION['written_question_count'][$id]??$_GET['count']??(count($questions)?:4))));
if(!$questions)for($i=0;$i<$count;$i++)$questions[]=['question_number'=>$i+1,'max_points'=>number_format((floor(10000/$count)+($i<10000%$count?1:0))/100,2,'.',''),'question_type'=>$exam['format']==='mixed'&&$i===0?'test':'written','prompt'=>'','correct_answer'=>'A'];
$hasGrades=testQuery($db,'SELECT id FROM exam_results WHERE exam_id=? LIMIT 1',[$id])->get_result()->num_rows>0;
$hasOutcome=testQuery($db,'SELECT exam_id FROM exam_outcome_versions WHERE exam_id=?',[$id])->get_result()->num_rows>0;
$locked=$hasOutcome||$hasGrades||$exam['status']==='published'||$exam['offering_status']!=='active'||$exam['term_status']!=='open';
if($_SERVER['REQUEST_METHOD']==='POST')try{
 if(!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf']))throw new DomainException('Geçersiz istek.');
 $input=$_POST['questions']??null;if(!is_array($input)||count($input)<1||count($input)>200)throw new DomainException('1–200 soru gir.');
 if(count($input)!==$count)throw new DomainException('Soru sayısı sınav oluşturulurken seçilen sayıyla aynı olmalı.');
 ksort($input,SORT_NUMERIC);$normalized=[];$sum=0;$kinds=[];
 foreach(array_values($input) as $i=>$q){
  if(!is_array($q))throw new DomainException('Soru verisi geçersiz.');$kind=$q['kind']??'written';$points=cents($q['points']??'');$prompt=trim((string)($q['prompt']??''));$answer=$q['answer']??'';
  if(!in_array($kind,['written','test'],true)||($exam['format']==='written'&&$kind!=='written'))throw new DomainException('Klasik sınavda yalnızca klasik soru olabilir.');
  if($points<=0||$points>10000||mb_strlen($prompt)>5000)throw new DomainException('Soru puanı 0’dan büyük, en fazla 100 olmalı.');
  if($kind==='test')$answer=acceptedChoices($answer);
  $sum+=$points;$kinds[$kind]=true;$normalized[]=['number'=>$i+1,'points'=>$points/100,'kind'=>$kind,'prompt'=>$prompt,'answer'=>$kind==='test'?$answer:null];
 }
 if($sum!==10000)throw new DomainException('Soru puanlarının toplamı 100 olmalı. Şu an: '.number_format($sum/100,2,',',''));
 if($exam['format']==='mixed'&&count($kinds)!==2)throw new DomainException('Karma sınavda en az bir test ve bir klasik soru olmalı.');
 $db->begin_transaction();$exam=structuredExam($db,$id,true);writableExam($exam);
 if(testQuery($db,'SELECT exam_id FROM exam_outcome_versions WHERE exam_id=?',[$id])->get_result()->num_rows)throw new DomainException('Çıktı sürümü sabitlenmiş sınavın soru yapısı değiştirilemez.');
 if($exam['status']==='published'||testQuery($db,'SELECT id FROM exam_results WHERE exam_id=? LIMIT 1',[$id])->get_result()->num_rows)throw new DomainException('Not girilmiş sınavın soru yapısı değiştirilemez.');
 testQuery($db,'DELETE d FROM question_details d JOIN exam_questions q ON q.id=d.question_id WHERE q.exam_id=?',[$id]);testQuery($db,'DELETE FROM exam_questions WHERE exam_id=?',[$id]);
 foreach($normalized as $q){testQuery($db,'INSERT INTO exam_questions(exam_id,question_number,max_points) VALUES (?,?,?)',[$id,$q['number'],$q['points']]);$qid=$db->insert_id;testQuery($db,'INSERT INTO question_details(question_id,question_type,prompt,correct_answer) VALUES (?,?,?,?)',[$qid,$q['kind'],$q['prompt'],$q['answer']]);}
 structuredAudit($db,'question_setup',$id,$questions,$normalized,'Soru türleri ve puan dağılımı kaydedildi.');$db->commit();header('Location: grading.php?exam='.$id);exit;
}catch(DomainException $e){$db->rollback();$error=$e->getMessage();if(isset($input)&&is_array($input)){$questions=[];foreach(array_values($input) as $i=>$q)if(is_array($q))$questions[]=['question_number'=>$i+1,'max_points'=>is_string($q['points']??null)?$q['points']:'','question_type'=>$q['kind']??'written','prompt'=>$q['prompt']??'','correct_answer'=>$q['answer']??'A'];}}catch(mysqli_sql_exception $e){$db->rollback();appErrorLog($e->getMessage());$error='Sorular kaydedilemedi.';}
structuredHeader($exam,'Soru ve puan dağılımı');
echo '<link rel="stylesheet" href="../assets/question-setup.css?v=2">';
 
?>
<?php if(!$locked):?><p class="question-setup-hint"><a href="question-ai.php?embed=1&amp;exam=<?=$id?>">Sınav kâğıdından soru, cevap ve puanları Gemini ile ayrıştır</a></p><?php endif;?><p class="question-setup-hint">Toplam 100 puanı sorulara dağıt.<?php if($exam['format']==='mixed'):?> Test sorularında doğru şıkkı seç.<?php endif;?></p><?php if($error):?><div class="alert error" data-toast="error" role="alert"><?=h($error)?></div><?php endif;?><?php if($locked):?><div class="alert">Bu sınavın soru yapısı değiştirilemez. <a href="grading.php?exam=<?=$id?>">Not girişini aç →</a></div><?php endif;?>
<form method="post" id="question-setup" class="question-setup-theme"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><div class="score-summary" id="point-total" aria-live="polite"></div><div class="report-scroll"><table class="report"><thead><tr><th>Soru</th><th>Tür</th><th>Açıklama / soru metni (isteğe bağlı)</th><th>Azami puan</th><?php if($exam['format']==='mixed'):?><th>Doğru şık (test)</th><?php endif;?></tr></thead><tbody>
<?php foreach($questions as $i=>$q):?><tr><td><?=$i+1?></td><td><?php if($exam['format']==='mixed'):?><select name="questions[<?=$i?>][kind]" class="question-kind" <?=$locked?'disabled':''?>><option value="written" <?=$q['question_type']==='written'?'selected':''?>>Klasik</option><option value="test" <?=$q['question_type']==='test'?'selected':''?>>Test</option></select><?php else:?><input type="hidden" name="questions[<?=$i?>][kind]" value="written">Klasik<?php endif;?></td><td><textarea name="questions[<?=$i?>][prompt]" maxlength="5000" rows="2" placeholder="Soru metnini yaz (isteğe bağlı)" <?=$locked?'disabled':''?>><?=h($q['prompt']??'')?></textarea></td><td><input class="question-points" type="number" name="questions[<?=$i?>][points]" min="0.01" max="100" step="0.01" value="<?=h(str_replace(',','.',$q['max_points']))?>" required <?=$locked?'disabled':''?>></td><?php if($exam['format']==='mixed'):?><td><div class="multi-correct"><?php $selected=is_array($q['correct_answer']??null)?$q['correct_answer']:explode('|',$q['correct_answer']??'A');foreach(['A','B','C','D','E'] as $choice):?><label><input class="correct-choice" type="checkbox" name="questions[<?=$i?>][answer][]" value="<?=$choice?>" <?=in_array($choice,$selected,true)?'checked':''?> <?=$locked?'disabled':''?>><?=$choice?></label><?php endforeach;?></div><small>Bir veya birden fazla doğru şık seç.</small></td><?php endif;?></tr><?php endforeach;?></tbody></table></div><?php if(!$locked):?><button class="save">Kaydet ve öğrenci notlarına geç</button><?php endif;?></form></section></main><script src="../assets/structured.js?v=5"></script></body></html>
