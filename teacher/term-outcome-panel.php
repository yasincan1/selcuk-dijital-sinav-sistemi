<section class="term-outcome-comparison"><h2>Öğrenme çıktısı tanımlarındaki değişiklikler</h2>
<p>Seçili dönem/şubeyle karşılaştırılan dönemlerin sınavlarında sabitlenen çıktı kopyaları kullanılır. Çıktı tanımı değiştiyse başarı oranlarını doğrudan aynı ölçüm gibi yorumlama.</p>
<?php if(!$selected||count($comparison)<2):?><p>Karşılaştırılacak başka dönem/şube yok.</p>
<?php elseif(!$outcomeSnapshots[$selectedId]):?><p>Seçili dönem/şubenin sınavlarında sabitlenmiş öğrenme çıktısı bulunmuyor; tanım farkı hesaplanamaz.</p>
<?php else:?>
  <?php foreach($comparison as $o):$otherId=(int)$o['id'];if($otherId===$selectedId)continue;$snapshot=$outcomeSnapshots[$otherId];$diff=$outcomeDifferences[$otherId];?>
  <article><h3><?=h(termLabel($o))?></h3>
  <?php if(!$snapshot):?><p>Bu dönem/şubede sabitlenmiş öğrenme çıktısı yok; karşılaştırılamıyor.</p>
  <?php else:?><p>Seçili sürüm #<?=$outcomeSnapshots[$selectedId]['version']?> · Karşı dönem sürümü #<?=$snapshot['version']?><?php if($snapshot['multiple_versions']||$outcomeSnapshots[$selectedId]['multiple_versions']):?> · Birden fazla sınav sürümü var; en son sabitlenen sürümler karşılaştırıldı.<?php endif;?></p>
    <?php if(!array_filter($diff)):?><p>Çıktı kodları ve açıklamaları aynı.</p><?php else:?>
    <ul>
    <?php foreach($diff['changed'] as $item):?><li><strong><?=h($item['code'])?> · Tanım değişti:</strong> <?=h($item['old'])?> → <?=h($item['new'])?></li><?php endforeach;?>
    <?php foreach($diff['added'] as $item):?><li><strong><?=h($item['code'])?> · Eklendi:</strong> <?=h($item['new'])?></li><?php endforeach;?>
    <?php foreach($diff['removed'] as $item):?><li><strong><?=h($item['code'])?> · Kaldırıldı:</strong> <?=h($item['old'])?></li><?php endforeach;?>
    </ul><?php endif;endif;?></article>
  <?php endforeach; ?>
<?php endif;?></section>
