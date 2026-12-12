<?php
declare(strict_types=1);

/** Turn checked outcome × question cells into weighted links. */
function manualOutcomeMatrixLinks(array $selection, array $outcomes, int $questionCount): array
{
    if ($questionCount < 1) throw new DomainException('Soru sayısı geçersiz.');
    $validIds = array_map(static fn(array $outcome): int => (int)$outcome['id'], $outcomes);
    $valid = array_fill_keys($validIds, true);
    $byQuestion = [];
    foreach ($selection as $outcomeId => $questions) {
        if (!ctype_digit((string)$outcomeId) || !isset($valid[(int)$outcomeId]) || !is_array($questions)) {
            throw new DomainException('Geçersiz öğrenme çıktısı seçimi.');
        }
        foreach ($questions as $number => $checked) {
            if (!ctype_digit((string)$number) || (int)$number < 1 || (int)$number > $questionCount || $checked !== '1') {
                throw new DomainException('Geçersiz soru eşleştirmesi.');
            }
            $byQuestion[(int)$number][(int)$outcomeId] = true;
        }
    }
    $links = [];
    for ($number = 1; $number <= $questionCount; $number++) {
        $chosen = array_values(array_filter($validIds, static fn(int $id): bool => isset($byQuestion[$number][$id])));
        if (!$chosen) throw new DomainException('Soru '.$number.' için en az bir öğrenme çıktısı seç.');
        $share = intdiv(10000, count($chosen));
        foreach ($chosen as $index => $outcomeId) {
            $links[] = [
                'question' => $number,
                'outcome' => $outcomeId,
                'basis' => $share + ($index === 0 ? 10000 - $share * count($chosen) : 0),
                'type' => $index === 0 ? 'primary' : 'secondary',
            ];
        }
    }
    return $links;
}
