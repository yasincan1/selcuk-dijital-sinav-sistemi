<?php
declare(strict_types=1);

/** Evidence-based draft suggestions. This function never changes grades or mappings. */
function improvementSuggestions(array $questionStats, array $outcomeReport, array $links, int $studentCount): array
{
    if ($studentCount < 5) return [];
    $outcomes = $outcomeReport['items'] ?? [];
    $byQuestion = [];
    foreach ($links as $link) {
        $number = (int)($link['question_number'] ?? 0);
        $outcomeId = (int)($link['outcome_id'] ?? 0);
        if ($number > 0 && isset($outcomes[$outcomeId])) {
            $byQuestion[$number][] = $outcomes[$outcomeId];
        }
    }
    $suggestions = [];
    foreach ($questionStats as $item) {
        if (!empty($item['cancelled']) || !isset($item['difficulty']) || $item['difficulty'] === null) continue;
        $number = (int)($item['number'] ?? 0);
        $rate = (float)$item['difficulty'] * 100;
        if ($number < 1 || !is_finite($rate) || $rate < 0 || $rate > 100 || $rate >= 60) continue;
        $linked = $byQuestion[$number] ?? [];
        $outcomeDetails = [];
        foreach ($linked as $outcome) {
            if (($outcome['mean'] ?? null) !== null) {
                $outcomeDetails[] = ['code' => (string)$outcome['code'], 'rate' => round((float)$outcome['mean'], 1)];
            }
        }
        $priority = $rate < 40 ? 'Öncelikli' : 'İzlenecek';
        $kind = ($item['kind'] ?? '') === 'test' ? 'test' : 'written';
        $action = $kind === 'test'
            ? 'Sorunun kökünü, doğru cevabı ve çeldiricileri gözden geçir; ilgili konuyu kısa bir uygulamayla yeniden işle.'
            : 'Puanlama ölçütünü ve öğrenci cevaplarını gözden geçir; ilgili konuda örnek çözüm ve geri bildirim planla.';
        $mean=isset($item['mean'])&&$item['mean']!==null?(float)$item['mean']:null;$max=isset($item['max'])?(float)$item['max']:null;
        $reason = 'Soru '.$number.' için ortalama başarı %'.number_format($rate, 1, ',', '.').' ('.$studentCount.' öğrencinin sonuçları).';
        if($mean!==null&&$max!==null&&$max>0)$reason.=' Hesap: '.number_format($mean,2,',','.').' / '.number_format($max,2,',','.').' × 100.';
        if ($outcomeDetails) {
            $parts = array_map(static fn(array $o): string => $o['code'].' %'.number_format($o['rate'], 1, ',', '.'), $outcomeDetails);
            $reason .= ' Eşleşen öğrenme çıktısı başarısı: '.implode(', ', $parts).'.';
        } else {
            $reason .= ' Bu soruya bağlı, ölçülmüş bir öğrenme çıktısı yok.';
        }
        $suggestions[] = ['question' => $number, 'rate' => round($rate, 1), 'priority' => $priority,'student_count'=>$studentCount,'mean_points'=>$mean,'max_points'=>$max,
            'outcomes' => $outcomeDetails, 'reason' => $reason, 'action' => $action];
    }
    usort($suggestions, static fn(array $a, array $b): int => $a['rate'] <=> $b['rate'] ?: $a['question'] <=> $b['question']);
    return array_slice($suggestions, 0, 6);
}
