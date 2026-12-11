<?php
declare(strict_types=1);

function aiReviewH($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Render review actions for both the test wizard and written/mixed mapping page. */
function aiReviewPanel(array $proposal, array $outcomes, string $action, callable $tokens, bool $readonly = false, string $formAction = ''): void
{
    if (isset($proposal['model'])) echo '<p class="ai-review-model">Öneri modeli: '.aiReviewH(($proposal['model_provider'] ?? 'Google Gemini').' · '.$proposal['model']).'</p>';
    $labels = [];
    foreach ($outcomes as $outcome) $labels[(int)$outcome['id']] = $outcome['code'].' · '.$outcome['description'];
    $pendingCount = count(array_filter($proposal['questions'] ?? [], static fn($question) => ($question['review_status'] ?? 'pending') === 'pending'));
    if (!$readonly && $pendingCount): ?>
<form class="ai-review-bulk" method="post" action="<?=aiReviewH($formAction)?>"><?php $tokens();?><input type="hidden" name="action" value="<?=aiReviewH($action)?>"><input type="hidden" name="decision" value="accept_all"><span><?=$pendingCount?> bekleyen öneri</span><button type="submit">Tüm bekleyenleri kabul et</button></form>
<?php endif;
    foreach ($proposal['questions'] ?? [] as $question):
        $number = (int)($question['number'] ?? 0);
        $relations = $question['relations'] ?? (isset($question['outcome_id'], $question['reason'])
            ? [['outcome_id' => $question['outcome_id'], 'relation_type' => 'primary', 'share_percent' => 100, 'reason' => $question['reason']]] : []);
        $status = $question['review_status'] ?? 'pending';
        $statusName = ['pending' => 'İnceleme bekliyor', 'accepted' => 'Kabul edildi', 'edited' => 'Düzenlendi', 'deleted' => 'Öneri silindi'][$status] ?? 'İnceleme bekliyor';
        ?>
<article class="ai-review-question" id="ai-question-<?=$number?>">
  <div class="ai-review-question-head"><strong>Soru <?=$number?></strong><span class="ai-review-status ai-review-<?=aiReviewH($status)?>"><?=aiReviewH($statusName)?></span></div>
  <p class="ai-review-question-text"><?=aiReviewH($question['text'] ?? '')?></p>
  <?php if ($relations):?><div class="ai-review-relations"><?php foreach ($relations as $relation):?><div class="ai-review-relation"><div><span class="ai-review-type <?=($relation['relation_type'] ?? '') === 'primary' ? 'primary' : 'secondary'?>"><?=($relation['relation_type'] ?? '') === 'primary' ? 'Birincil' : 'İkincil'?></span><strong><?=aiReviewH($labels[(int)($relation['outcome_id'] ?? 0)] ?? 'Bilinmeyen çıktı')?></strong><b>%<?=(int)($relation['share_percent'] ?? 0)?></b></div><p><?=aiReviewH($relation['reason'] ?? '')?></p></div><?php endforeach;?></div>
  <?php else:?><p class="ai-review-empty">Bu sorunun önerisi kaldırıldı. Düzenle bölümünden yeni bir çıktı seçebilir veya elle eşleştirebilirsin.</p><?php endif;?>
  <?php if (!$readonly):?>
  <div class="ai-review-actions">
    <form method="post" action="<?=aiReviewH($formAction)?>"><?php $tokens();?><input type="hidden" name="action" value="<?=aiReviewH($action)?>"><input type="hidden" name="question_number" value="<?=$number?>"><button type="submit" name="decision" value="accept" <?=$relations?'':'disabled'?>>Kabul et</button><button type="submit" name="decision" value="delete" class="ai-review-delete" <?=$status==='deleted'?'disabled':''?>>Öneriyi sil</button></form>
    <details class="ai-review-editor"><summary>Düzenle</summary><form method="post" action="<?=aiReviewH($formAction)?>"><?php $tokens();?><input type="hidden" name="action" value="<?=aiReviewH($action)?>"><input type="hidden" name="decision" value="edit"><input type="hidden" name="question_number" value="<?=$number?>">
    <?php foreach ($relations as $i => $relation):?><div class="ai-review-edit-row"><label>Öğrenme çıktısı<select name="relations[<?=$i?>][outcome_id]" required><?php foreach ($outcomes as $outcome):?><option value="<?=(int)$outcome['id']?>" <?=(int)$relation['outcome_id']===(int)$outcome['id']?'selected':''?>><?=aiReviewH($outcome['code'].' · '.$outcome['description'])?></option><?php endforeach;?></select></label><label>İlişki<select name="relations[<?=$i?>][relation_type]"><option value="primary" <?=$relation['relation_type']==='primary'?'selected':''?>>Birincil</option><option value="secondary" <?=$relation['relation_type']==='secondary'?'selected':''?>>İkincil</option></select></label><label>Pay (%)<input type="number" name="relations[<?=$i?>][share_percent]" min="1" max="100" value="<?=(int)$relation['share_percent']?>" required></label><label>Gerekçe<input name="relations[<?=$i?>][reason]" maxlength="300" value="<?=aiReviewH($relation['reason'])?>" required></label><label class="ai-review-remove"><input type="checkbox" name="relations[<?=$i?>][remove]" value="1"> Sil</label></div><?php endforeach;?>
    <?php if (count($relations) < min(5, count($outcomes))): $i=count($relations);?><div class="ai-review-edit-row ai-review-add-row"><label>Yeni çıktı<select name="relations[<?=$i?>][outcome_id]"><option value="">İsteğe bağlı</option><?php foreach ($outcomes as $outcome):?><option value="<?=(int)$outcome['id']?>"><?=aiReviewH($outcome['code'].' · '.$outcome['description'])?></option><?php endforeach;?></select></label><label>İlişki<select name="relations[<?=$i?>][relation_type]"><option value="secondary">İkincil</option><option value="primary" <?=$relations?'':'selected'?>>Birincil</option></select></label><label>Pay (%)<input type="number" name="relations[<?=$i?>][share_percent]" min="1" max="100"></label><label>Gerekçe<input name="relations[<?=$i?>][reason]" maxlength="300" placeholder="Kısa gerekçe"></label></div><?php endif;?>
    <p class="ai-review-hint">Toplam pay %100 ve tam bir birincil çıktı olmalı. Silmek istediğin ilişkiyi işaretleyip kaydet.</p><button type="submit" class="ai-review-save">Değişiklikleri kaydet</button></form></details>
  </div>
  <?php endif;?>
</article>
<?php endforeach;
}
