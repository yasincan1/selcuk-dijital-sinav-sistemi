<section id="improvements" class="dashboard-improvements">
  <h2>İyileştirme önerileri</h2>
  <p class="dashboard-note">Soru başarısı ve eşleşen öğrenme çıktısı ortalamasından oluşturulan inceleme önerileridir. Notları veya eşleştirmeleri değiştirmez.</p>
  <p class="dashboard-note">Başarı oranı = sorunun ortalama puanı / azami puanı × 100. Öğrenme çıktısı oranı yalnız ölçülen eşleşmiş sorulardan gelir. AI bu sayıları hesaplamaz veya değiştirmez.</p>
  <p><a href="improvement-actions.php?course=<?=(int)$exam['offering_id']?>">Kararlaştırılan önlemleri ve sonraki dönem etkilerini izle →</a></p>
  <?php if($improvementReviews):?><div class="improvement-downloads"><span>Öğretmen değerlendirmesi raporu</span><a href="export-pdf.php?<?=h($query)?>&amp;report=improvement">PDF indir</a><a href="export-excel.php?<?=h($query)?>&amp;report=improvement">Excel indir</a><a href="export-word.php?<?=h($query)?>&amp;report=improvement">Word indir</a></div><?php endif;?>
  <?php if (!empty($_SESSION['improvement_notice'])): ?><p class="improvement-feedback" role="status"><?=h($_SESSION['improvement_notice'])?></p><?php unset($_SESSION['improvement_notice']); endif; ?>
  <?php if (!empty($_SESSION['improvement_error'])): ?><p class="improvement-feedback error" role="alert"><?=h($_SESSION['improvement_error'])?></p><?php unset($_SESSION['improvement_error']); endif; ?>
  <?php if (count($records) < 5): ?>
    <p>Güvenilir bir öneri listesi için en az 5 tamamlanmış öğrenci sonucu gerekli.</p>
  <?php elseif (!$improvements): ?>
    <p>Bu sınavda başarı oranı %60'ın altında kalan etkin soru yok.</p>
  <?php else: ?>
    <div class="improvement-list">
    <?php foreach ($improvements as $suggestion): ?>
      <article>
        <div class="improvement-heading"><strong>Soru <?=$suggestion['question']?></strong><span class="improvement-priority <?=$suggestion['priority']==='Öncelikli'?'urgent':''?>"><?=h($suggestion['priority'])?></span><b>%<?=nf($suggestion['rate'],1)?></b></div>
        <p class="improvement-evidence"><strong>Sayısal kanıt:</strong> <?=h($suggestion['reason'])?></p>
        <?php if(isset($suggestion['source'])):?><p class="improvement-verified">AI taslağı güncel analizle doğrulandı · <?=h($suggestion['student_count'])?> öğrenci · <?=h($suggestion['source'])?></p><?php endif;?>
        <p><strong>Öneri<?=isset($suggestion['source'])?' ('.h($suggestion['source']).')':''?>:</strong> <?=h($suggestion['action'])?></p>
        <?php $review=$improvementReviews[$suggestion['question']]??null; if($review): ?><p class="improvement-saved"><strong><?=h($review['decision']==='accepted'?'Kabul edildi':'Öğretmen düzenledi')?></strong> · <?=h($review['teacher_text'])?></p><?php endif; ?>
        <div class="improvement-controls">
          <form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="question_number" value="<?=$suggestion['question']?>"><button name="decision" value="accepted" type="submit">Öneriyi kabul et</button></form>
          <details><summary>Öneriyi düzenle</summary><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="decision" value="edited"><input type="hidden" name="question_number" value="<?=$suggestion['question']?>"><label>Öğretmen değerlendirmesi<textarea name="teacher_text" maxlength="2000" required><?=h($review&&$review['decision']==='edited'?$review['teacher_text']:$suggestion['action'])?></textarea></label><button type="submit">Düzenlemeyi kaydet</button></form></details>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($improvements): ?>
    <details class="improvement-ai-options">
      <summary>Gemini ile farklı öneriler üret <span>İsteğe bağlı</span></summary>
      <div class="improvement-ai-options-body">
        <p>Yukarıdaki öneriler mevcut başarı verilerinden oluşturuldu. Farklı öneriler istersen Gemini ile yeni bir taslak hazırlayabilirsin; mevcut değerlendirmelerin korunur.</p>
        <?php if ($aiDraft): ?><p class="improvement-ai-last">Son Gemini taslağı: <?=h($aiDraft['model_name'].' · '.$aiDraft['generated_at'])?></p><?php endif; ?>
        <form method="post" action="improvement-ai-generate.php?<?=h($query)?>" class="improvement-ai-form">
          <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
          <label class="improvement-ai-consent"><input type="checkbox" name="ai_consent" value="yes" required><span>Soru ve çıktıların kimliksiz toplu başarı verilerinin Gemini’ye gönderilmesini onaylıyorum.</span></label>
          <button type="submit">Yeni öneriler oluştur</button>
        </form>
      </div>
    </details>
  <?php endif; ?>
  <div class="improvement-own"><h3>Kendi değerlendirmeni yaz</h3><?php if(isset($improvementReviews[0])):?><p class="improvement-saved"><?=h($improvementReviews[0]['teacher_text'])?></p><?php endif;?><form method="post" action="improvement-review.php?<?=h($query)?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="decision" value="custom"><input type="hidden" name="question_number" value="0"><label for="own-improvement">Sınav sonuçlarına ilişkin değerlendirme</label><textarea id="own-improvement" name="teacher_text" maxlength="2000" required><?=h($improvementReviews[0]['teacher_text']??'')?></textarea><button type="submit">Değerlendirmeyi kaydet</button></form></div>
</section>
