<?php
declare(strict_types=1);

require_once __DIR__.'/document-service.php';
require_once __DIR__.'/docx-rich.php';
require_once dirname(__DIR__).'/config/gemini.php';
require_once __DIR__.'/ai-privacy.php';

/** Keep readable suggestions; leave missing content blank for the teacher to verify. */
function questionAiNormalize(array $response, int $count, string $format, array $validImageIds = []): array
{
    if (!isset($response['questions']) || !is_array($response['questions']) || count($response['questions']) > $count * 2) {
        throw new DomainException('Gemini soru listesi geçersiz. Hiçbir öneri kaydedilmedi.');
    }
    $questions = [];
    foreach ($response['questions'] as $raw) {
        if (!is_array($raw)) throw new DomainException('Gemini soru verisi geçersiz.');
        $number = filter_var($raw['number'] ?? null, FILTER_VALIDATE_INT);
        if ($number === false || $number < 1 || $number > $count) {
            throw new DomainException('Gemini geçersiz soru numarası döndürdü. Öneri kaydedilmedi; belgeyi kontrol edip yeniden dene.');
        }
        if (isset($questions[$number])) {
            $otherText = is_string($raw['text'] ?? null) ? trim($raw['text']) : '';
            $questions[$number]['reviewNotes'][] = 'Gemini bu soru numarasını yineledi. Diğer metin: '.($otherText !== '' ? mb_substr($otherText, 0, 180) : 'okunamadı').'. Kaynak belgeyle karşılaştır.';
            continue;
        }
        $reviewNotes = [];
        $kind = is_string($raw['kind'] ?? null) ? $raw['kind'] : '';
        if (!in_array($kind, ['test', 'written'], true) || ($format === 'test' && $kind !== 'test') || ($format === 'written' && $kind !== 'written')) {
            $reviewNotes[] = 'Soru türü güvenle okunamadı; türü kontrol et.';
            $kind = $format === 'mixed' ? '' : $format;
        }
        foreach (['text', 'answer', 'points'] as $field) if (!is_string($raw[$field] ?? null)) {
            $reviewNotes[] = $field.' alanı okunamadı; kaynak belgeyle karşılaştır.';
            $raw[$field] = '';
        }
        $text = trim($raw['text']);
        $answer = trim($raw['answer']);
        $points = trim($raw['points']);
        if (mb_strlen($text) > 3500 || mb_strlen($answer) > 5000 || mb_strlen($points) > 20) {
            throw new DomainException('Gemini soru metni, cevabı veya puanı geçersiz.');
        }
        if ($text === '') $reviewNotes[] = 'Soru metni okunamadı. Sınav kâğıdından elle gir.';
        if ($kind === 'test' && $answer === '') $reviewNotes[] = 'Doğru cevap bulunamadı. Şıkkı elle seç.';
        if ($format !== 'test' && $points === '') $reviewNotes[] = 'Azami puan bulunamadı. Puanı elle gir.';
        $options = [];
        $sourceOptions = $raw['options'] ?? [];
        if (!is_array($sourceOptions)) { $sourceOptions = []; $reviewNotes[] = 'Seçenekler okunamadı; kaynak belgeyle karşılaştır.'; }
        foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
            if (!is_string($sourceOptions[$letter] ?? '')) { $sourceOptions[$letter] = ''; $reviewNotes[] = $letter.' seçeneği okunamadı.'; }
            $option = trim($sourceOptions[$letter] ?? '');
            if (mb_strlen($option) > 300) throw new DomainException('Gemini seçeneği çok uzun.');
            $options[$letter] = $option;
        }
        if ($kind === 'test' && count(array_filter($options, fn($option) => $option !== '')) < 2) {
            $reviewNotes[] = 'Test seçenekleri eksik. En az iki seçeneği kaynak belgeden tamamla.';
        }
        if ($kind === 'test' && $answer !== '' && !preg_match('/^[A-E](?:[|,;\/ ]+[A-E])*$/D', strtoupper($answer))) {
            $reviewNotes[] = 'Doğru cevap kesin okunamadı. Şıkkı kaynak belgeyle karşılaştır.';
        }
        try { $sourcePage = questionAiSourcePage($raw['source_page'] ?? 0); }
        catch (DomainException $e) { $sourcePage = 0; $reviewNotes[] = 'Kaynak sayfa okunamadı.'; }
        try { $imageRefs = questionAiImageRefs($raw['image_refs'] ?? [], $validImageIds); }
        catch (DomainException $e) { $imageRefs = []; $reviewNotes[] = 'Görsel eşleştirmesi doğrulanamadı; elle kontrol et.'; }
        $questions[$number] = compact('number', 'kind', 'text', 'options', 'answer', 'points', 'sourcePage', 'imageRefs', 'reviewNotes');
    }
    foreach (range(1, $count) as $number) if (!isset($questions[$number])) {
        $kind = $format === 'mixed' ? '' : $format;
        $text = $answer = $points = '';
        $options = array_fill_keys(['A', 'B', 'C', 'D', 'E'], '');
        $sourcePage = 0;
        $imageRefs = [];
        $reviewNotes = ['Gemini bu soruyu okuyamadı. Soru metnini, türünü, cevabını ve puanını sınav kâğıdından kontrol ederek gir.'];
        $questions[$number] = compact('number', 'kind', 'text', 'options', 'answer', 'points', 'sourcePage', 'imageRefs', 'reviewNotes');
    }
    ksort($questions, SORT_NUMERIC);
    return array_values($questions);
}

function questionAiPropose(array $exam, array $document, int $count, bool $consented = false): array
{
    if (!geminiReady()) throw new DomainException('Gemini bağlantısı hazır değil.');
    $path = documentStorage().DIRECTORY_SEPARATOR.$document['stored_name'];
    if (!is_file($path) || !hash_equals($document['sha256'], hash_file('sha256', $path))) {
        throw new DomainException('Sınav kâğıdının bütünlüğü doğrulanamadı.');
    }
    aiPrivacyCheck($path, $document['extension'], $consented);
    aiPrivacyCheckText((string)$exam['code']."\n".(string)$exam['name'], 'Ders bilgisinde');
    $adapterPath = documentStorage().DIRECTORY_SEPARATOR.'ai-adapter.php';
    if (!is_file($adapterPath)) throw new DomainException('Gemini adaptörü bulunamadı.');
    $adapter = require $adapterPath;
    if (!is_callable($adapter)) throw new DomainException('Gemini adaptörü geçersiz.');
    $transferBytes = aiPrivacyDocumentForTransfer($path, $document['extension']);
    $response = $adapter([
        'task' => 'extract_exam_questions',
        'course' => ['code' => $exam['code'], 'name' => $exam['name']],
        'format' => $exam['format'],
        'question_count' => $count,
        'document' => [
            'extension' => $document['extension'],
            'sha256' => hash('sha256', $transferBytes),
            'content_base64' => base64_encode($transferBytes),
        ],
    ]);
    if (!is_array($response)) throw new DomainException('Gemini yanıtı geçersiz.');
    $validImageIds = $document['extension'] === 'docx'
        ? array_keys(docxRichParts(file_get_contents($path))['images'])
        : [];
    return questionAiNormalize($response, $count, $exam['format'], $validImageIds);
}

/** Validate the edited preview before it changes any exam data. */
function questionAiApproved(array $input, int $count, string $format, array $validImageIds = []): array
{
    if (count($input) !== $count) throw new DomainException('Bütün soruları kontrol et.');
    $questions = [];
    $sum = 0;
    $kinds = [];
    foreach (range(1, $count) as $number) {
        $raw = $input[$number] ?? null;
        if (!is_array($raw)) throw new DomainException('Soru '.$number.' eksik.');
        if (!is_string($raw['kind'] ?? null) || !is_array($raw['options'] ?? null)) throw new DomainException('Soru '.$number.' alanları geçersiz.');
        $kind = $raw['kind'];
        if (!in_array($kind, ['test', 'written'], true) || ($format === 'test' && $kind !== 'test') || ($format === 'written' && $kind !== 'written')) {
            throw new DomainException('Soru '.$number.' türü geçersiz.');
        }
        foreach (['text', 'answer', 'points'] as $field) if (!is_string($raw[$field] ?? null)) {
            throw new DomainException('Soru '.$number.' alanları geçersiz.');
        }
        $text = trim($raw['text']);
        $answer = trim($raw['answer']);
        $points = trim($raw['points']);
        if ($text === '' || mb_strlen($text) > 3500 || mb_strlen($answer) > 5000) throw new DomainException('Soru '.$number.' metnini kontrol et.');
        $options = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
            if (!is_string($raw['options'][$letter] ?? '')) throw new DomainException('Soru '.$number.' seçeneği geçersiz.');
            $option = trim($raw['options'][$letter] ?? '');
            if (mb_strlen($option) > 300) throw new DomainException('Soru '.$number.' seçeneği çok uzun.');
            $options[$letter] = $option;
        }
        $sourcePage = questionAiSourcePage($raw['source_page'] ?? 0);
        $imageRefs = questionAiImageRefs($raw['image_refs'] ?? [], $validImageIds);
        if ($kind === 'test') {
            $selected = $raw['correct'] ?? [];
            if (!is_array($selected)) throw new DomainException('Soru '.$number.' doğru şıkkını seç.');
            $answer = acceptedChoices($selected);
            if (count(array_filter($options, fn($v) => $v !== '')) < 2) throw new DomainException('Soru '.$number.' için en az iki seçeneği kontrol et.');
            foreach (explode('|', $answer) as $letter) if ($options[$letter] === '') throw new DomainException('Soru '.$number.' doğru şıkkının metni boş.');
        }
        if ($format === 'test') {
            $expected = (int)floor(10000 / $count) + ($number <= 10000 % $count ? 1 : 0);
            if ($points !== '' && questionAiCents($points) !== $expected) {
                throw new DomainException('Soru '.$number.' puanı bu testin eşit puan dağılımından farklı. Sınav ayarını kontrol et.');
            }
            $points = number_format($expected / 100, 2, '.', '');
        } else {
            $cents = questionAiCents($points);
            if ($cents < 1) throw new DomainException('Soru '.$number.' puanını gir.');
            $sum += $cents;
            $points = number_format($cents / 100, 2, '.', '');
        }
        $kinds[$kind] = true;
        $questions[] = compact('number', 'kind', 'text', 'options', 'answer', 'points', 'sourcePage', 'imageRefs');
    }
    if ($format !== 'test' && $sum !== 10000) throw new DomainException('Soru puanları toplamı 100 olmalı.');
    if ($format === 'mixed' && count($kinds) !== 2) throw new DomainException('Karma sınavda test ve klasik soru bulunmalı.');
    return $questions;
}

function questionAiSourcePage($value): int
{
    if (!is_int($value) && (!is_string($value) || !preg_match('/^\d{1,3}$/D', $value))) {
        throw new DomainException('Kaynak sayfa numarası geçersiz.');
    }
    $page = (int)$value;
    if ($page < 0 || $page > 200) throw new DomainException('Kaynak sayfa numarası geçersiz.');
    return $page;
}

function questionAiImageRefs($value, array $valid): array
{
    if (!is_array($value) || count($value) > 20) throw new DomainException('Görsel referansları geçersiz.');
    $refs = [];
    foreach ($value as $ref) {
        if (!is_string($ref) || !in_array($ref, $valid, true)) throw new DomainException('Belgelerinde olmayan görsel referansı var.');
        $refs[$ref] = true;
    }
    return array_keys($refs);
}

function questionAiCents(string $value): int
{
    if (!preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/D', $value)) throw new DomainException('Puan en fazla iki ondalık basamaklı sayı olmalı.');
    $cents = (int)round((float)str_replace(',', '.', $value) * 100);
    if ($cents > 10000) throw new DomainException('Soru puanı 100’ü aşamaz.');
    return $cents;
}
