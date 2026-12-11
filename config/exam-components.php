<?php
declare(strict_types=1);
function examTypes():array{return ['midterm'=>'Vize','final'=>'Final','resit'=>'Bütünleme','project'=>'Proje','homework'=>'Ödev','practical'=>'Uygulama','quiz'=>'Kısa sınav'];}
function weightedComponents():array{$types=examTypes();unset($types['resit']);return $types;}
function componentWeights(?array $rules=null):array{
 $rules??=['midterm'=>40,'final'=>60];$out=[];foreach(weightedComponents() as $key=>$label){$value=$rules[$key]??($key==='midterm'?40:($key==='final'?60:0));if(!is_numeric($value)||!is_finite((float)$value)||$value<0||$value>100)throw new DomainException('Geçersiz bileşen ağırlığı.');$out[$key]=(float)$value;}if(abs(array_sum($out)-100)>.00001)throw new DomainException('Değerlendirme ağırlıkları toplamı %100 olmalı.');return $out;
}
