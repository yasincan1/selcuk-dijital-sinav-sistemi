<?php
declare(strict_types=1);

require_once __DIR__.'/roster-reader.php';

/** Keep Word text order, table cells, math structure and embedded images together. */
function docxRichParts(string $bytes): array
{
    $files = rosterZip($bytes);
    if (!isset($files['word/document.xml'])) throw new DomainException('Word içeriği bulunamadı.');
    $xml = rosterXml($files['word/document.xml']);
    $xp = new DOMXPath($xml);
    $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $rels = [];
    if (isset($files['word/_rels/document.xml.rels'])) {
        $relationships = rosterXml($files['word/_rels/document.xml.rels']);
        foreach ($relationships->getElementsByTagName('Relationship') as $relationship) {
            if ($relationship->getAttribute('TargetMode') === 'External') continue;
            if (!str_ends_with($relationship->getAttribute('Type'), '/image')) continue;
            $target = docxRichPath($relationship->getAttribute('Target'));
            if ($target !== null && isset($files[$target])) $rels[$relationship->getAttribute('Id')] = $target;
        }
    }
    $body = $xp->query('/w:document/w:body')->item(0);
    if (!$body) throw new DomainException('Word gövdesi okunamadı.');
    $context = ['files' => $files, 'rels' => $rels, 'images' => [], 'by_path' => [], 'image_bytes' => 0];
    $parts = [];
    $transcript = [];
    $sent = [];
    foreach ($body->childNodes as $node) {
        if (!$node instanceof DOMElement) continue;
        $refs = [];
        if ($node->localName === 'p') $text = docxRichParagraph($node, $context, $refs);
        elseif ($node->localName === 'tbl') $text = docxRichTable($node, $context, $refs);
        else continue;
        if ($text === '' && !$refs) continue;
        $transcript[] = $text;
        if ($text !== '') $parts[] = ['type' => 'text', 'text' => $text."\n"];
        foreach (array_unique($refs) as $id) {
            if (isset($sent[$id])) continue;
            $sent[$id] = true;
            $image = $context['images'][$id];
            if ($image['mime'] === null) {
                $parts[] = ['type' => 'text', 'text' => $id.' is present in the original Word document but has an unsupported image format.'."\n"];
                continue;
            }
            $parts[] = ['type' => 'text', 'text' => $id.': '.($image['alt'] ?: 'embedded exam image')."\n"];
            $parts[] = ['type' => 'image', 'mime_type' => $image['mime'], 'data' => base64_encode($image['bytes'])];
        }
    }
    $text = trim(implode("\n\n", $transcript));
    if ($text === '' || mb_strlen($text) > 200000) throw new DomainException('Word metni boş veya çok uzun.');
    if (count($context['images']) > 20 || $context['image_bytes'] > 8388608) throw new DomainException('Word belgesinde işlenebilecekten fazla görsel var. PDF olarak yükle.');
    return ['parts' => $parts, 'images' => $context['images'], 'text' => $text];
}

function docxRichPath(string $target): ?string
{
    if ($target === '' || str_contains($target, '\\') || preg_match('/^[a-z]+:/i', $target)) return null;
    $path = str_starts_with($target, '/') ? ltrim($target, '/') : 'word/'.$target;
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') {
            if (!$parts) return null;
            array_pop($parts);
        } else $parts[] = $part;
    }
    $normalized = implode('/', $parts);
    return str_starts_with($normalized, 'word/media/') ? $normalized : null;
}

function docxRichParagraph(DOMElement $paragraph, array &$context, array &$refs): string
{
    $style = '';
    foreach ($paragraph->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'pStyle') as $node) {
        $style = $node->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'val');
        break;
    }
    $code = preg_match('/code|source|verbatim|program|kod/i', $style);
    if (!$code) foreach ($paragraph->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'rFonts') as $font) {
        if (preg_match('/consolas|courier|monaco/i', $font->getAttributeNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'ascii'))) { $code = true; break; }
    }
    $raw = docxRichInline($paragraph, $context, $refs);
    $text = $code ? rtrim($raw) : trim($raw);
    if ($text === '') return '';
    return $code ? "```\n".$text."\n```" : $text;
}

function docxRichTable(DOMElement $table, array &$context, array &$refs): string
{
    $rows = [];
    $w = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    foreach ($table->childNodes as $row) {
        if (!$row instanceof DOMElement || $row->namespaceURI !== $w || $row->localName !== 'tr') continue;
        $cells = [];
        foreach ($row->childNodes as $cell) {
            if (!$cell instanceof DOMElement || $cell->namespaceURI !== $w || $cell->localName !== 'tc') continue;
            $chunks = [];
            foreach ($cell->childNodes as $child) {
                if (!$child instanceof DOMElement) continue;
                if ($child->namespaceURI === $w && $child->localName === 'p') $chunks[] = docxRichParagraph($child, $context, $refs);
                elseif ($child->namespaceURI === $w && $child->localName === 'tbl') $chunks[] = docxRichTable($child, $context, $refs);
            }
            $cells[] = str_replace(['|', "\n"], ['\\|', '<br>'], trim(implode("\n", $chunks)));
        }
        if ($cells) $rows[] = $cells;
    }
    if (!$rows) return '';
    $width = max(array_map('count', $rows));
    $lines = ['[TABLO]'];
    foreach ($rows as $index => $cells) {
        $lines[] = '| '.implode(' | ', array_pad($cells, $width, '')).' |';
        if ($index === 0) $lines[] = '| '.implode(' | ', array_fill(0, $width, '---')).' |';
    }
    return implode("\n", $lines).' [/TABLO]';
}

function docxRichInline(DOMNode $node, array &$context, array &$refs): string
{
    $result = '';
    foreach ($node->childNodes as $child) {
        if (!$child instanceof DOMElement) continue;
        $name = $child->localName;
        $ns = $child->namespaceURI;
        if ($ns === 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' && $name === 'pPr') continue;
        if (($ns === 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' && $name === 't')
            || ($ns === 'http://schemas.openxmlformats.org/officeDocument/2006/math' && $name === 't')) $result .= $child->textContent;
        elseif ($ns === 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' && $name === 'tab') $result .= "\t";
        elseif ($ns === 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' && $name === 'br') $result .= "\n";
        elseif ($ns === 'http://schemas.openxmlformats.org/officeDocument/2006/math' && in_array($name, ['oMath', 'oMathPara'], true)) $result .= '$'.docxRichMath($child).'$';
        elseif ($ns === 'http://schemas.openxmlformats.org/drawingml/2006/main' && $name === 'blip') {
            $rid = $child->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
            $path = $context['rels'][$rid] ?? null;
            if ($path) {
                if (!isset($context['by_path'][$path])) {
                    $id = 'G'.(count($context['images']) + 1);
                    $bytes = $context['files'][$path];
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
                    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) $mime = null;
                    $context['by_path'][$path] = $id;
                    $context['image_bytes'] += strlen($bytes);
                    if (count($context['images']) >= 20 || $context['image_bytes'] > 8388608) throw new DomainException('Word belgesinde işlenebilecekten fazla görsel var. PDF olarak yükle.');
                    $alt = '';
                    $parent = $child->parentNode;
                    while ($parent && $parent->localName !== 'drawing') $parent = $parent->parentNode;
                    if ($parent instanceof DOMElement) foreach ($parent->getElementsByTagNameNS('http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing', 'docPr') as $docPr) {
                        $alt = trim($docPr->getAttribute('descr') ?: $docPr->getAttribute('title'));
                        break;
                    }
                    $context['images'][$id] = ['id' => $id, 'path' => $path, 'mime' => $mime, 'bytes' => $bytes, 'alt' => mb_substr($alt, 0, 200)];
                }
                $id = $context['by_path'][$path];
                $refs[] = $id;
                $result .= '[Görsel '.$id.']';
            } else $result .= '[Görsel: Word ilişkisinde bulunamadı]';
        } else $result .= docxRichInline($child, $context, $refs);
    }
    return $result;
}

function docxRichMath(DOMElement $node): string
{
    $name = $node->localName;
    $children = [];
    foreach ($node->childNodes as $child) if ($child instanceof DOMElement) $children[$child->localName][] = $child;
    $get = static function (string $key) use ($children): string {
        return isset($children[$key][0]) ? docxRichMath($children[$key][0]) : '';
    };
    if ($name === 't') return $node->textContent;
    if ($name === 'f') return '\\frac{'.$get('num').'}{'.$get('den').'}';
    if ($name === 'sSup') return $get('e').'^{' .$get('sup').'}';
    if ($name === 'sSub') return $get('e').'_{'.$get('sub').'}';
    if ($name === 'sSubSup') return $get('e').'_{'.$get('sub').'}^{'.$get('sup').'}';
    if ($name === 'rad') return '\\sqrt'.($get('deg') !== '' ? '['.$get('deg').']' : '').'{'.$get('e').'}';
    $text = '';
    foreach ($node->childNodes as $child) if ($child instanceof DOMElement && !in_array($child->localName, ['fPr', 'sSupPr', 'sSubPr', 'radPr', 'ctrlPr'], true)) $text .= docxRichMath($child);
    return $text;
}
