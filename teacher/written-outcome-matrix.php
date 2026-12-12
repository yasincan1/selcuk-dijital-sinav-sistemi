<?php
declare(strict_types=1);
$savedDocument=testQuery($db,'SELECT id,original_name FROM question_documents WHERE exam_id=? ORDER BY id DESC LIMIT 1',[$id])->get_result()->fetch_assoc();
$proposal=$aiProposal;
$proposalCells=[];$proposalQuestions=[];
foreach($proposal['questions']??[] as $item){
 $number=(int)($item['number']??0);$proposalQuestions[$number]=$item;
 foreach($item['relations']??[] as $relation)$proposalCells[(int)$relation['outcome_id']][$number]=$relation;
}
function writtenMatrix(array $outcomes,array $questions,array $cells,bool $locked,string $mode):void{
 echo '<form method="post" class="written-matrix-form entry-'.($mode==='api'?'api':'manual').'-mapping"><input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'"><input type="hidden" name="revision" value="'.(int)($GLOBALS['bound']['revision']??0).'"><input type="hidden" name="mapping_mode" value="'.h($mode).'">';
 echo '<div class="entry-matrix-scroll"><table class="entry-outcome-matrix"><thead><tr><th scope="col">Öğrenme çıktısı</th>';
 foreach($questions as $question)echo '<th scope="col">S'.(int)$question['question_number'].'</th>';
 echo '</tr></thead><tbody>';
 foreach($outcomes as $outcome){$oid=(int)$outcome['id'];echo '<tr><th scope="row"><strong>'.h($outcome['code']).'</strong><span>'.h($outcome['description']).'</span></th>';
  foreach($questions as $question){$number=(int)$question['question_number'];$relation=$cells[$oid][$number]??null;$checked=isset($_POST['mapping_mode'])&&$_POST['mapping_mode']===$mode?isset($_POST['outcome_matrix'][$oid][$number]):$relation!==null;
   $hint=is_array($relation)&&isset($relation['reason'])?($relation['relation_type']==='primary'?'Birincil':'İkincil').' · %'.$relation['share_percent'].' · '.$relation['reason']:'';
   echo '<td><input type="checkbox" name="outcome_matrix['.$oid.']['.$number.']" value="1" aria-label="'.h($outcome['code'].' · Soru '.$number).'"'.($hint!==''?' title="'.h($hint).'"':'').($checked?' checked':'').($locked?' disabled':'').'></td>';
  }echo '</tr>';
 }
 echo '</tbody></table></div><div class="entry-matrix-footer"><span class="entry-matrix-count" data-total="'.count($questions).'" aria-live="polite"></span><span class="entry-matrix-footer-note">Her soru için en az bir çıktı seç.</span></div>';
 if(!$locked)echo '<div class="entry-matrix-confirm-wrap"><label class="entry-matrix-confirm"><input type="checkbox" name="confirm" value="yes"><span>Soru–çıktı eşleştirmelerini kontrol ettim.</span></label><p class="entry-matrix-validation" role="alert" hidden></p></div><button class="save">Eşleştirmeleri onayla ve analize geç</button>';
 echo '</form>';
}
$manualCells=[];foreach($values as $number=>$relations)foreach($relations as $oid=>$relation)$manualCells[(int)$oid][(int)$number]=$relation;
?>
<link rel="stylesheet" href="../assets/exam-entry.css?v=25">
<?php if(!empty($_SESSION['written_ai_error'])):?><div class="alert error" role="alert"><?=h($_SESSION['written_ai_error'])?></div><?php unset($_SESSION['written_ai_error']);endif;?>
<div class="entry-mapping-switch" data-entry-exam="<?=$id?>" role="group" aria-label="Eşleştirme yöntemi">
 <label class="entry-mapping-choice"><input type="radio" name="entry_mapping_mode" value="api" checked><span><strong>API ile eşleştir</strong><small>Sınav kâğıdını yükle, önerileri inceleyip onayla.</small></span></label>
 <label class="entry-mapping-choice"><input type="radio" name="entry_mapping_mode" value="manual"><span><strong>Elle eşleştir</strong><small>Dosya yüklemeden her sorunun çıktısını kendin seç.</small></span></label>
</div>
<div class="entry-outcome-layout written-entry-outcome-layout">
 <div class="entry-mapping-panel" data-entry-mode-panel="api">
  <h3>Sınav kâğıdı</h3>
  <?php if(!$locked):?><form method="post" enctype="multipart/form-data" action="written-ai.php?exam=<?=$id?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="document"><label class="entry-upload"><strong>Soruların bulunduğu sınav kâğıdı</strong><span>PDF / Word (.docx) · En fazla 2 MB</span><input type="file" name="document" accept=".pdf,.docx" required><small data-file-name></small></label><button class="save">Sınav kâğıdını kaydet</button></form><?php endif;?>
  <?php if($savedDocument):?><p class="entry-document-name">Kaydedilen: <a href="question-files.php?exam=<?=$id?>&amp;download=<?=(int)$savedDocument['id']?>"><?=h($savedDocument['original_name'])?></a></p><?php endif;?>
  <?php if(!$locked):?><div class="entry-api-status"><strong><?=entryAiAvailable()?'API bağlantısı hazır':'API bağlantısı bekleniyor'?></strong><p><?=entryAiAvailable()?'Sınav soruları için öğrenme çıktısı eşleştirme önerilerini oluştur.':'API bağlantısı henüz hazır değil. Otomatik öneri oluşturulmadı.'?></p><form method="post" action="written-ai.php?exam=<?=$id?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="ai"><label class="entry-check"><input type="checkbox" name="ai_consent" value="yes" required> Sınav kâğıdını kişisel bilgiler açısından kontrol ettim; Gemini aktarımını onaylıyorum.</label><button class="save" <?=!entryAiAvailable()||!$savedDocument?'disabled':''?>>API ile soruları eşleştir</button></form></div><?php endif;?>
 </div>
 <div class="entry-mapping-panel" data-entry-mode-panel="manual" hidden>
  <h3>Soruları çıktılarla eşleştir</h3><p class="entry-hint">Satırdaki çıktıyı ilgili sorularla işaretle. Bir soruda birden fazla çıktı seçilirse puan eşit paylaşılır; listedeki ilk seçili çıktı birincil olur.</p>
  <?php writtenMatrix($outcomes,$questions,$manualCells,$locked,'manual');?>
 </div>
 <div class="entry-outcome-reference"><h3>Bologna öğrenme çıktıları</h3><p class="entry-hint">Ders sürümü #<?=$vid?></p><ol class="entry-outcomes"><?php foreach($outcomes as $outcome):?><li><strong><?=h($outcome['code'])?></strong><p><?=h($outcome['description'])?></p></li><?php endforeach;?></ol></div>
</div>
<div class="entry-approval-placeholder" data-entry-mode-panel="api" id="ai-review"><h3>Öğretmen onayı</h3>
 <?php if($proposal):?><p class="entry-hint">Gemini önerileri işaretli geldi. Çıktı satırındaki kutuları değiştirerek önerileri düzenle; her soruda en az bir çıktı seçili kalsın.</p><p class="ai-review-model"><?=h(($proposal['model_provider']??'Google Gemini').' · '.($proposal['model']??'Model bilgisi yok'))?></p>
 <?php writtenMatrix($outcomes,$questions,$proposalCells,$locked,'api');?>
 <details class="entry-api-evidence"><summary>Soru metinleri ve öneri gerekçeleri</summary><ol><?php foreach($proposalQuestions as $number=>$item):?><li><strong>Soru <?=$number?></strong><p><?=h($item['text']??'')?></p><?php foreach($item['relations']??[] as $relation):$label='';foreach($outcomes as $outcome)if((int)$outcome['id']===(int)$relation['outcome_id']){$label=$outcome['code'];break;}?><small><?=h($label.' · %'.$relation['share_percent'].' · '.$relation['reason'])?></small><?php endforeach;?></li><?php endforeach;?></ol></details>
 <?php elseif($bound):?><?php writtenMatrix($outcomes,$questions,$manualCells,true,'api');?>
 <?php else:?><p>API önerileri oluşturulduğunda eşleştirme matrisi burada görünecek.</p><?php endif;?>
</div>
</section></main><script src="../assets/written-outcome-matrix.js?v=2" defer></script></body></html>
