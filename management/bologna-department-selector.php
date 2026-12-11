<?php if(count($accessibleDepartments)>1):?>
<form method="get" class="bologna-department-selector">
 <label>Bölüm
  <select name="department"><?php foreach($accessibleDepartments as $item):?><option value="<?=(int)$item['id']?>" <?=$department===(int)$item['id']?'selected':''?>><?=mh($item['faculty'].' · '.$item['name'])?></option><?php endforeach;?></select>
 </label>
 <button class="save">Bölümü aç</button>
</form>
<?php endif;?>
