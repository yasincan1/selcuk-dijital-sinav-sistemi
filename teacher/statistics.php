<?php
 declare(strict_types=1);
 require_once __DIR__.'/test-functions.php';
 function detailedStats(array $records,array $questions,array $aggregateScores=[]):array{
  $scores=array_merge(array_column($records,'score'),$aggregateScores);sort($scores,SORT_NUMERIC);$n=count($scores);$questionN=count($records);$mean=$n?array_sum($scores)/$n:null;$median=$n?($scores[(int)floor(($n-1)/2)]+$scores[(int)floor($n/2)])/2:null;$variance=0;
  foreach($scores as $score)$variance+=($score-$mean)**2;
  $bands=array_fill_keys(['0–49','50–59','60–69','70–79','80–89','90–100'],0);$letters=array_fill_keys(['AA','BA','BB','CB','CC','DC','FF'],0);$passed=0;
  foreach($scores as $score){$band=$score<50?'0–49':($score<60?'50–59':($score<70?'60–69':($score<80?'70–79':($score<90?'80–89':'90–100'))));$bands[$band]++;if($score>=50)$passed++;$rounded=(int)round($score);foreach([[88,'AA'],[80,'BA'],[73,'BB'],[66,'CB'],[60,'CC'],[50,'DC'],[0,'FF']] as [$min,$letter])if($rounded>=$min){$letters[$letter]++;break;}}
  $items=[];
  foreach($questions as $index=>$question){
   if($question['cancelled']??false){$items[]=$question+['mean'=>$questionN?$question['max']:null,'difficulty'=>null,'discrimination'=>null,'reason'=>'İptal soru: başarı ve ayırt edicilik hesaplanmaz.','full'=>0,'zero'=>0,'choices'=>[],'values'=>[]];continue;}
   $bookChoices=[];$values=[];$choices=array_fill_keys(['A','B','C','D','E','Boş','Çift'],0);$full=0;$zero=0;
   foreach($records as $record){$value=(float)$record['points'][$index];$values[]=$value;if(abs($value-$question['max'])<.00001)$full++;if($value==0)$zero++;if($question['kind']==='test'){$answer=$record['answers'][$index]??'';$choices[$answer===''?'Boş':(isDoubleMark($answer)?'Çift':$answer)]++;$book=$record['booklet']??'A';if(!isset($bookChoices[$book]))$bookChoices[$book]=array_fill_keys(['A','B','C','D','E','Boş','Çift'],0);$bookChoices[$book][$answer===''?'Boş':(isDoubleMark($answer)?'Çift':$answer)]++;}}
   $avg=$questionN?array_sum($values)/$questionN:null;$discrimination=null;$reason='En az 10 tamamlanmış ve eşleşmiş sonuç gerekir.';
   if($questionN>=10){$ranked=$records;$rankValue=fn($r)=>(float)($r['base_score']??$r['score']);usort($ranked,fn($a,$b)=>$rankValue($a)<=>$rankValue($b));$k=max(1,(int)floor($questionN*.27));if($rankValue($ranked[$k-1])===$rankValue($ranked[$k])||$rankValue($ranked[$questionN-$k-1])===$rankValue($ranked[$questionN-$k]))$reason='Üst/alt grup sınırlarında eşit notlar var; güvenilir grup ayrımı yapılamadı.';elseif($rankValue($ranked[0])===$rankValue($ranked[$questionN-1]))$reason='Notlar aynı; ayırt edicilik hesaplanamaz.';else{$low=array_slice($ranked,0,$k);$high=array_slice($ranked,-$k);$lo=array_sum(array_map(fn($r)=>(float)$r['points'][$index],$low))/$k;$hi=array_sum(array_map(fn($r)=>(float)$r['points'][$index],$high))/$k;$discrimination=($hi-$lo)/$question['max'];$reason='Üst ve alt yüzde 27 grubunun normalize puan ortalamaları farkı; grup başına '.$k.' kişi.';}}
   $items[]=$question+['mean'=>$avg,'difficulty'=>$questionN?$avg/$question['max']:null,'discrimination'=>$discrimination,'reason'=>$reason,'full'=>$full,'zero'=>$zero,'choices'=>$choices,'book_choices'=>$bookChoices,'values'=>$values];
  }
  return ['n'=>$n,'question_n'=>$questionN,'mean'=>$mean,'median'=>$median,'std'=>$n?sqrt($variance/$n):null,'min'=>$n?$scores[0]:null,'max'=>$n?$scores[$n-1]:null,'passed'=>$passed,'pass_rate'=>$n?$passed/$n*100:null,'bands'=>$bands,'letters'=>$letters,'items'=>$items];
 }
