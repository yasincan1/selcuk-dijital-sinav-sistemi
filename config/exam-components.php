<?php
declare(strict_types=1);
function examTypes():array{return ['midterm'=>'Vize','final'=>'Final','resit'=>'Bütünleme','project'=>'Proje','homework'=>'Ödev','practical'=>'Uygulama','quiz'=>'Kısa sınav'];}
function weightedComponents():array{$types=examTypes();unset($types['resit']);return $types;}
function componentWeights(?array $rules=null):array{
 $rules??=['midterm'=>40,'final'=>60];$out=[];foreach(weightedComponents() as $key=>$label){$value=$rules[$key]??($key==='midterm'?40:($key==='final'?60:0));if(!is_numeric($value)||!is_finite((float)$value)||$value<0||$value>100)throw new DomainException('Geçersiz bileşen ağırlığı.');$out[$key]=(float)$value;}if(abs(array_sum($out)-100)>.00001)throw new DomainException('Değerlendirme ağırlıkları toplamı %100 olmalı.');return $out;
}
function groupedAssessmentPlan(array $primary,array $groups):array{
 $main=[];$inner=[];$effective=array_fill_keys(array_keys(weightedComponents()),0.0);
 foreach(['midterm','final'] as $group){
  $value=$primary[$group]??null;if(!is_numeric($value)||!is_finite((float)$value)||(float)$value<0||(float)$value>100)throw new DomainException('Vize ve final ana ağırlıklarını kontrol et.');$main[$group]=(float)$value;
  $inner[$group]=[];foreach([$group,'project','homework','practical','quiz'] as $part){$v=$groups[$group][$part]??null;if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>100)throw new DomainException('Grup içi ağırlıkları kontrol et.');$inner[$group][$part]=(float)$v;$effective[$part]+=$main[$group]*(float)$v/100;}
  if(abs(array_sum($inner[$group])-100)>.00001)throw new DomainException(($group==='midterm'?'Vize':'Final').' grubunun iç toplamı %100 olmalı.');
 }
 if(abs(array_sum($main)-100)>.00001)throw new DomainException('Vize ve final ana ağırlıkları toplamı %100 olmalı.');
 componentWeights($effective);
 return $effective+['primary'=>$main,'groups'=>$inner];
}
