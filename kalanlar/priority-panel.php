<section class="priority-panel" aria-labelledby="priority-title">
 <div class="priority-heading"><div><h2 id="priority-title">Geliştirme sırası ve teslim kapsamı</h2><p>Öncelik uygulama sırasını belirler. Kısmi ve test bekleyen işler teslim listesinden çıkmaz.</p></div><a href="kaynak.php#section7">Yönergedeki sıra →</a></div>
 <div class="priority-summary"><strong><?=$priorityData['actual_count']?> / <?=$priorityData['expected_count']?> görev kayıtlı</strong><span><?=$priorityData['open_count']?> görevde uygulama veya kabul açık · <?=$priorityData['acceptance_count']?> kabul maddesi bekliyor</span></div>
 <?php if($priorityData['problems']):?><div class="priority-error"><strong>Kapsam uyuşmazlığı:</strong> <?=mh(implode('; ',$priorityData['problems']))?></div><?php endif;?>
 <ol class="priority-stages">
 <?php foreach($priorityData['stages'] as $stage):$task=$stage['task'];?><li><span class="stage-number"><?=$stage['number']?></span><div><strong><?=mh($stage['title'])?></strong><small><?=mh($stage['priority'])?> · <?=mh($labels[$task['status']]??'Durum yok')?> · <?=mh($tests[$task['test']]??'Test durumu yok')?></small></div></li><?php endforeach;?>
 </ol>
 <a class="priority-detail" href="#group11">Aşama ayrıntıları ve açık işler →</a>
</section>
