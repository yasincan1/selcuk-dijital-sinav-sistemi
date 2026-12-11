<?php
declare(strict_types=1);
require_once __DIR__.'/dean-rules.php';
function courseGrade(float $midterm, float $final, ?float $resit = null, bool $absent = false, ?array $rules = null, array $additional = []): array
{
    if ($absent) return ['score'=>0,'letter'=>'F','point'=>0.0];
    $rules ??= defaultDeanRules();
    $grades=['midterm'=>$midterm,'final'=>$resit??$final]+$additional;$total=0;
    foreach(componentWeights($rules) as $key=>$weight){if($weight<=0)continue;$v=$grades[$key]??null;if($v===null||!is_numeric($v)||!is_finite((float)$v)||$v<0||$v>100)throw new DomainException('Ağırlıklı değerlendirme notu eksik veya geçersiz: '.examTypes()[$key]);$total+=(float)$v*$weight/100;}
    $score = (int) round($total, 0, PHP_ROUND_HALF_UP);
    foreach ($rules['bands'] as [$min,$letter,$point]) {
        if ($score >= $min) return ['score'=>$score,'letter'=>$letter,'point'=>(float)$point];
    }
    throw new InvalidArgumentException('Invalid grade');
}
