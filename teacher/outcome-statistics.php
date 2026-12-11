<?php
declare(strict_types=1);
/** Weighted earned / weighted available; cancelled questions never measure outcomes. */
function outcomeStatistics(array $outcomes,array $links,array $questions,array $records,float $threshold):array {
 if(!is_finite($threshold)||$threshold<0||$threshold>100)throw new DomainException('Başarı eşiği 0–100 arasında olmalı.');
 $items=[];foreach($outcomes as $o)$items[(int)$o['id']]=['id'=>(int)$o['id'],'code'=>$o['code'],'description'=>$o['description'],'max'=>0.0,'questions'=>[],'rates'=>[]];
 $byQuestion=[];foreach($links as $l){$n=(int)$l['question_number'];$oid=(int)$l['outcome_id'];$b=(int)$l['share_basis'];if(!isset($items[$oid])||$b<1||$b>10000)throw new DomainException('Çıktı eşleştirmesi geçersiz.');if(isset($byQuestion[$n][$oid]))throw new DomainException('Yinelenen çıktı eşleştirmesi.');$byQuestion[$n][$oid]=$b;}
 foreach($byQuestion as $shares)if(array_sum($shares)!==10000)throw new DomainException('Soru payları toplamı %100 olmalı.');
 $active=[];$unmapped=0;$cancelled=0;
 foreach($questions as $index=>$q){$n=(int)$q['number'];if($q['cancelled']??false){$cancelled++;continue;}if((float)$q['max']<=0)continue;if(empty($byQuestion[$n])){$unmapped++;continue;}$active[$index]=$q;foreach($byQuestion[$n] as $oid=>$basis){$items[$oid]['max']+=(float)$q['max']*$basis/10000;$items[$oid]['questions'][]=$n;}}
 $students=[];
 foreach($records as $record){$earned=array_fill_keys(array_keys($items),0.0);foreach($active as $index=>$q){if(!array_key_exists($index,$record['points'])||!is_numeric($record['points'][$index]))throw new DomainException('Eksik öğrenci soru puanı.');$p=(float)$record['points'][$index];if(!is_finite($p)||$p<0||$p>(float)$q['max']+0.00001)throw new DomainException('Soru puanı geçersiz.');foreach($byQuestion[(int)$q['number']] as $oid=>$basis)$earned[$oid]+=$p*$basis/10000;}
  $cells=[];foreach($items as $oid=>&$item){$rate=$item['max']>0?100*$earned[$oid]/$item['max']:null;if($rate!==null)$item['rates'][]=$rate;$cells[$oid]=['earned'=>$item['max']>0?$earned[$oid]:null,'max'=>$item['max'],'rate'=>$rate,'status'=>$rate===null?'Ölçülmedi':($rate+1e-9>=$threshold?'Yeterli':'Eksik')];}unset($item);$students[]=['student_id'=>$record['student_id']??null,'cells'=>$cells];
 }
 foreach($items as &$item){$n=count($item['rates']);$item['mean']=$n?array_sum($item['rates'])/$n:null;$item['reached']=$n?count(array_filter($item['rates'],fn($r)=>$r+1e-9>=$threshold)):0;$item['reached_rate']=$n?100*$item['reached']/$n:null;$item['status']=$item['max']<=0?'Ölçülmedi':($n===0?'Yetersiz veri':($item['mean']+1e-9>=$threshold?'Yeterli':'Eksik'));}unset($item);
 return ['items'=>$items,'students'=>$students,'n'=>count($records),'unmapped'=>$unmapped,'cancelled'=>$cancelled,'threshold'=>$threshold];
}
