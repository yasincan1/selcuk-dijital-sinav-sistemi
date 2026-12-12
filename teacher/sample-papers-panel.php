<section id="sample-papers" class="sample-papers-panel">
  <h2>Örnek cevap kâğıtları</h2>
  <p class="dashboard-note">Sınavda kayıtlı öğrenci cevaplarından seçildi. Her puan aralığının ortasına en yakın bir sonuç gösterilir; taranmış fiziksel kâğıt değildir.</p>
  <div class="sample-paper-grid">
  <?php foreach (['high'=>['Yüksek başarı','80–100'], 'medium'=>['Orta başarı','50–79'], 'low'=>['Düşük başarı','0–49']] as $band=>$label): $sample=$samplePapers[$band]; ?>
    <article>
      <span><?=h($label[0])?></span><small><?=h($label[1])?> puan</small>
      <?php if ($sample): ?><strong><?=nf($sample['score'])?> puan</strong><button type="button" data-sample-index="<?=$sample['index']?>" aria-controls="sample-paper-detail" aria-expanded="false">Cevap kâğıdını incele</button>
      <?php else: ?><p>Bu aralıkta tamamlanmış sonuç yok.</p><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <div id="sample-paper-detail" class="sample-paper-detail" hidden></div>
</section>
