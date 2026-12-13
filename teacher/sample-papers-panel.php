<section id="sample-papers" class="sample-papers-panel">
  <div class="sample-paper-head"><div><h2>Örnek cevap kâğıtları</h2><p class="dashboard-note">Yüksek, orta ve düşük başarı grubundaki gerçek öğrenci cevapları. Taranmış fiziksel kâğıt değildir.</p></div><form method="get" action="./"><input type="hidden" name="view" value="detailed"><input type="hidden" name="exam" value="<?=$examId?>"><input type="hidden" name="analysis" value="<?=$analysisId?>"><label>Grup başına kayıt<select name="sample_count"><?php foreach([1,2,3,5,10] as $n):?><option value="<?=$n?>" <?=$sampleCount===$n?'selected':''?>><?=$n?></option><?php endforeach;?></select></label><button type="submit">Göster</button></form></div>
  <div class="sample-paper-grid">
  <?php foreach (['high'=>['Yüksek başarı','80–100'], 'medium'=>['Orta başarı','50–79'], 'low'=>['Düşük başarı','0–49']] as $band=>$label): $samples=$samplePapers[$band]; ?>
    <article><span><?=h($label[0])?></span><small><?=h($label[1])?> puan · <?=count($samples)?> kayıt</small>
      <?php if($samples):?><ol><?php foreach($samples as $sample):?><li><strong><?=nf($sample['score'])?> puan</strong><button type="button" data-sample-index="<?=$sample['index']?>" aria-controls="sample-paper-detail" aria-expanded="false">Cevap kâğıdını incele</button></li><?php endforeach;?></ol>
      <?php else: ?><p>Bu aralıkta tamamlanmış sonuç yok.</p><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <a class="sample-export" href="sample-papers-export.php?<?=h($query)?>&amp;sample_count=<?=$sampleCount?>">Seçilen gerçek kayıtları indir (CSV)</a>
  <div id="sample-paper-detail" class="sample-paper-detail" hidden></div>
</section>