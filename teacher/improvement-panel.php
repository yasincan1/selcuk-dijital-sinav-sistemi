<section id="improvements" class="dashboard-improvements">
  <h2>İyileştirme önerileri</h2>
  <p class="dashboard-note">Öneriler soru başarısına ve eşleşen öğrenme çıktılarına dayanır. Notları veya eşleştirmeleri değiştirmez.</p>
  <?php if($improvementReviews):?><div class="improvement-downloads"><span>Öğretmen değerlendirmesi raporu</span><a href="export-pdf.php?<?=h($query)?>&amp;report=improvement">PDF indir</a><a href="export-excel.php?<?=h($query)?>&amp;report=improvement">Excel indir</a><a href="export-word.php?<?=h($query)?>&amp;report=improvement">Word indir</a></div><?php endif;?>
  <?php if (!empty($_SESSION['improvement_notice'])): ?><p class="improvement-feedback" role="status"><?=h($_SESSION['improvement_notice'])?></p><?php unset($_SESSION['improvement_notice']); endif; ?>
  <?php if (!empty($_SESSION['improvement_error'])): ?><p class="improvement-feedback error" role="alert"><?=h($_SESSION['improvement_error'])?></p><?php unset($_SESSION['improvement_error']); endif; ?>
  <?php if (count($records) < 5): ?>
    <p>Güvenilir bir öneri listesi için en az 5 tamamlanmış öğrenci sonucu gerekli.</p>
  <?php elseif (!$improvements): ?>
    <p>Bu sınavda başarı oranı %60'ın altında kalan etkin soru yok.</p>
  <?php else: ?>
    <?php $pendingImprovementCount=0;foreach($improvements as $item)if(!isset($improvementReviews[$item['question']]))$pendingImprovementCount++; ?>
    <div class="improvement-toolbar"><div><strong><?=count($improvements)?> öneri</strong><span><?=$pendingImprovementCount?> değerlendirme bekliyor</span></div><?php if($pendingImprovementCount):?><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><button name="decision" value="accepted_all" type="submit">Bekleyenlerin tümünü kabul et</button></form><?php endif;?></div>
    <div class="improvement-list">
    <?php foreach ($improvements as $suggestion): ?>
      <article>
        <div class="improvement-heading"><strong>Soru <?=$suggestion['question']?></strong><span class="improvement-priority <?=$suggestion['priority']==='Öncelikli'?'urgent':''?>"><?=h($suggestion['priority'])?></span><b>%<?=nf($suggestion['rate'],1)?></b></div>
        <p class="improvement-evidence"><?=h($suggestion['reason'])?></p>
        <?php if(isset($suggestion['source'])):?><p class="improvement-verified">AI taslağı güncel analizle doğrulandı · <?=h($suggestion['student_count'])?> öğrenci · <?=h($suggestion['source'])?></p><?php endif;?>
        <p class="improvement-action"><strong>Öneri</strong><?=h($suggestion['action'])?></p>
        <?php $review=$improvementReviews[$suggestion['question']]??null; if($review): ?><p class="improvement-saved"><strong><?=h($review['decision']==='accepted'?'Kabul edildi':'Öğretmen düzenledi')?></strong> · <?=h($review['teacher_text'])?></p><?php endif; ?>
        <div class="improvement-controls">
          <?php if(!$review):?><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="question_number" value="<?=$suggestion['question']?>"><button name="decision" value="accepted" type="submit">Öneriyi kabul et</button></form><?php endif;?>
          <details><summary>Öneriyi düzenle</summary><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="decision" value="edited"><input type="hidden" name="question_number" value="<?=$suggestion['question']?>"><label>Öğretmen değerlendirmesi<textarea name="teacher_text" maxlength="2000" required><?=h($review&&$review['decision']==='edited'?$review['teacher_text']:$suggestion['action'])?></textarea></label><button type="submit">Düzenlemeyi kaydet</button></form></details>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if(!isset($improvementReviews[0])):?><div class="improvement-overview-ai"><form method="post" action="improvement-overview-generate.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><label><input type="checkbox" name="ai_consent" value="yes" required> Anonim toplu sınav ölçümlerinin Gemini'ye gönderilmesini onaylıyorum.</label><button type="submit">Genel AI değerlendirme taslağı oluştur</button></form><?php if($overviewDraft):?><p><strong>AI taslağı hazır</strong> · <?=h($overviewDraft['model_name'])?> · <?=h($overviewDraft['generated_at'])?></p><?php endif;?></div><?php endif;?><div class="improvement-own"><h3>Genel değerlendirme</h3><?php if(isset($improvementReviews[0])):?><p class="improvement-saved"><?=h($improvementReviews[0]['teacher_text'])?></p><?php else:?><p>Sınav sonuçlarına ilişkin değerlendirmeni bir kez kaydedebilirsin.</p><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="decision" value="custom"><input type="hidden" name="question_number" value="0"><label for="own-improvement">Öğretmen değerlendirmesi</label><textarea id="own-improvement" name="teacher_text" maxlength="2000" required><?=h($overviewDraft['draft_text']??'')?></textarea><button type="submit">Değerlendirmeyi kaydet</button></form><?php endif;?></div>
</section>
