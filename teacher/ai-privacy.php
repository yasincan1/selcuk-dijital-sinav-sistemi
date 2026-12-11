<?php
declare(strict_types=1);
require_once __DIR__.'/docx-rich.php';

function aiPrivacyCheck(string $path, string $extension, bool $consented): void
{
    if (!$consented) throw new DomainException('Gemini aktarımı için kişisel veri kontrolü ve açık onay gerekli.');
    if (!is_file($path)) throw new DomainException('Sınav kâğıdı bulunamadı.');
    if ($extension === 'docx') {
        $bytes = file_get_contents($path);
        aiPrivacyCheckDocumentMetadata($bytes, 'docx');
        $text = docxRichParts($bytes)['text'];
        foreach (rosterZip($bytes) as $name => $content) {
            if (str_ends_with(strtolower($name), '.xml')) $text .= "\n".html_entity_decode(strip_tags($content), ENT_QUOTES|ENT_XML1, 'UTF-8');
        }
    } elseif ($extension === 'pdf') {
        $exe = getenv('BMU_PDFTOTEXT') ?: 'C:\\Program Files\\Git\\mingw64\\bin\\pdftotext.exe';
        if (!is_file($exe)) throw new DomainException('PDF kişisel veri denetimi kullanılamıyor. DOCX yükle veya PDF metin aracını yapılandır.');
        $proc = proc_open([$exe, '-enc', 'UTF-8', $path, '-'], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        if (!is_resource($proc)) throw new DomainException('PDF metni denetlenemedi.');
        $text = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $error = stream_get_contents($pipes[2]); fclose($pipes[2]);
        if (proc_close($proc) !== 0) throw new DomainException('PDF metni denetlenemedi. Belgeyi yeniden oluştur.');
    } else throw new DomainException('PDF veya DOCX gerekli.');
    if (!is_string($text) || trim($text) === '') throw new DomainException('Belgenin metni denetlenemedi. Taranmış belgeyi metin içeren PDF veya DOCX olarak yükle.');
    aiPrivacyCheckText($text, 'Sınav kâğıdında');
}
function aiPrivacyCheckDocumentMetadata(string $bytes, string $extension): void
{
    if ($extension === 'docx') {
        foreach (rosterZip($bytes) as $name => $content) {
            if (!preg_match('~(?:^|/)docProps/core\.xml$~i', $name)) continue;
            if (stripos($content, '<!DOCTYPE') !== false || stripos($content, '<!ENTITY') !== false) throw new DomainException('DOCX belge özellikleri güvenli biçimde denetlenemedi.');
            $xml = new DOMDocument();
            if (!@$xml->loadXML($content, LIBXML_NONET)) throw new DomainException('DOCX belge özellikleri denetlenemedi.');
            $xp = new DOMXPath($xml);
            foreach ($xp->query("//*[local-name()='creator' or local-name()='lastModifiedBy']") as $field) {
                if (trim($field->textContent) !== '') throw new DomainException('Belge özelliklerinde yazar bilgisi var. Kişisel bilgileri kaldırıp yeniden dene.');
            }
            aiPrivacyCheckText($xml->textContent, 'Belge özelliklerinde');
        }
    }
}
function aiPrivacyDocumentForTransfer(string $path, string $extension): string
{
    if ($extension !== 'pdf') return (string)file_get_contents($path);
    $python = getenv('BMU_PYTHON') ?: ((getenv('LOCALAPPDATA') ?: 'C:/Users/ACER/AppData/Local').'/Python/bin/python.exe');
    if (!is_file($python)) throw new DomainException('PDF aktarımı için meta veri temizleme aracı bulunamadı.');
    $output = tempnam(sys_get_temp_dir(), 'bmu-ai-pdf-');
    if ($output === false) throw new DomainException('PDF aktarım kopyası oluşturulamadı.');
    try {
        $process = proc_open([$python, '-I', __DIR__.'/pdf-ai-sanitize.py', $path, $output], [1=>['pipe','w'],2=>['pipe','w']], $pipes);
        if (!is_resource($process)) throw new DomainException('PDF meta verisi temizlenemedi.');
        stream_get_contents($pipes[1]); fclose($pipes[1]);
        stream_get_contents($pipes[2]); fclose($pipes[2]);
        if (proc_close($process) !== 0) throw new DomainException('PDF meta verisi temizlenemedi. PDF dosyasını kontrol et.');
        $bytes = file_get_contents($output);
        if (!is_string($bytes) || !str_starts_with($bytes, '%PDF-')) throw new DomainException('Temizlenmiş PDF doğrulanamadı.');
        return $bytes;
    } finally {
        @unlink($output);
    }
}
function aiPrivacyCheckText(string $text, string $source): void
{
    if (aiPrivacyContainsIdentifier($text) || aiPrivacyContainsPersonalName($text)) {
        throw new DomainException($source.' kişisel bilgi (ad, e-posta, telefon veya kimlik/öğrenci numarası) olabilir. Bilgileri kaldırıp yeniden dene.');
    }
}
function aiPrivacyContainsIdentifier(string $text): bool
{
    return preg_match('/[\p{L}\d._%+\-]+@[\p{L}\d.\-]+\.[\p{L}]{2,}|(?<!\d)(?:\+90|90|0)?[ .-]?5(?:[ .-]?\d){9}(?!\d)|(?<!\d)\d{8,11}(?!\d)/u', $text) === 1;
}

function aiPrivacyContainsPersonalName(string $text): bool
{
    return preg_match('/(?:^|[\r\n;|])[ \t]*(?:öğrenci[ \t]+ad[ıi]?[ \t]*(?:soyad[ıi]?)?|ad[ıi]?[ \t]+soyad[ıi]?|hazırlayan|öğretim[ \t]+(?:üyesi|eleman[ıi])|sınav[ \t]+sorumlusu)[ \t]*[:：-][ \t]*\p{L}[\p{L} \t.]{2,80}(?=$|[\r\n;|])/imu', $text) === 1;
}
