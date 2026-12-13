<?php
declare(strict_types=1);

/** Select one actual student result nearest the median within each score band. */
function representativePapers(array $records): array
{
    $bands = ['high'=>[], 'medium'=>[], 'low'=>[]];
    foreach ($records as $index => $record) {
        if (!isset($record['score'], $record['points']) || !is_numeric($record['score']) || !is_array($record['points'])) continue;
        $score = (float)$record['score'];
        if (!is_finite($score) || $score < 0 || $score > 100) continue;
        $band = $score >= 80 ? 'high' : ($score >= 50 ? 'medium' : 'low');
        $bands[$band][] = ['index'=>$index, 'score'=>$score, 'student_id'=>(int)($record['student_id']??0)];
    }
    $selected = [];
    foreach ($bands as $band => $items) {
        if (!$items) { $selected[$band] = null; continue; }
        usort($items, static fn(array $a,array $b):int => $a['score'] <=> $b['score'] ?: $a['index'] <=> $b['index']);
        $target = $items[intdiv(count($items)-1, 2)]['score'];
        usort($items, static fn(array $a,array $b):int => abs($a['score']-$target) <=> abs($b['score']-$target) ?: $a['index'] <=> $b['index']);
        $selected[$band] = $items[0];
    }
    return $selected;
}
function representativePaperSets(array $records,int $perBand):array{
 $perBand=max(1,min(10,$perBand));$bands=['high'=>[],'medium'=>[],'low'=>[]];
 foreach($records as $index=>$record){if(!isset($record['score'],$record['points'])||!is_numeric($record['score'])||!is_array($record['points']))continue;$score=(float)$record['score'];if(!is_finite($score)||$score<0||$score>100)continue;$band=$score>=80?'high':($score>=50?'medium':'low');$bands[$band][]=['index'=>$index,'score'=>$score,'student_id'=>(int)($record['student_id']??0)];}
 foreach($bands as &$items){if(!$items)continue;usort($items,static fn($a,$b):int=>$a['score']<=>$b['score']?:$a['index']<=>$b['index']);$median=$items[intdiv(count($items)-1,2)]['score'];usort($items,static fn($a,$b):int=>abs($a['score']-$median)<=>abs($b['score']-$median)?:$a['index']<=>$b['index']);$items=array_slice($items,0,$perBand);}unset($items);return $bands;
}
