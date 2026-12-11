<?php
declare(strict_types=1);
$format=$_GET['format']??'';
if(!in_array($format,['excel','pdf','word'],true)){http_response_code(400);exit('Geçersiz rapor biçimi.');}
require __DIR__.'/term-export-data.php';
require_once __DIR__.'/excel-writer.php';
if($format==='excel'){
 $bytes=excelWorkbook($sheets);$mime='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';$ext='xlsx';
}elseif($format==='word'){
 require_once __DIR__.'/word-writer.php';
 $bytes=wordReport($meta,$sheets,$termTitle,false,'Dönem Sonu Ders Değerlendirme Raporu',
 'Seçili dersin yayınlanmış sonuçları, aynı dersin dönem karşılaştırması ve sabit öğrenme çıktısı tanımlarındaki değişiklikler.',
 'Eksik notlar sıfır sayılmaz. Farklı dönemlerin öğrenci grupları farklı olabilir. Bireysel sonuçlar anonimdir. İndirme notları değiştirmez.');
 $mime='application/vnd.openxmlformats-officedocument.wordprocessingml.document';$ext='docx';
}else{
 require_once dirname(__DIR__).'/vendor/dompdf/autoload.inc.php';
 $escape=static fn($value):string=>htmlspecialchars((string)($value===null?'—':(is_float($value)?number_format($value,2,',',''):$value)),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
 $html='<html lang="tr"><head><link rel="icon" type="image/png" href="/bmu/assets/selcuk-logo.png?v=1"><meta charset="UTF-8"><style>@page{margin:14mm}body{font-family:DejaVu Sans;font-size:8px;color:#243244}h1{font-size:19px}h2{font-size:13px;margin:14px 0 6px}table{width:100%;border-collapse:collapse;table-layout:fixed;margin:8px 0}td,th{border:1px solid #d7dfe5;padding:5px;vertical-align:top;word-wrap:break-word}th{background:#287daf;color:#fff}tr:nth-child(even){background:#f2f6fa}thead{display:table-header-group}tr{page-break-inside:avoid}.section{page-break-before:always}.section:first-of-type{page-break-before:auto}</style></head><body><h1>Dönem Sonu Ders Değerlendirme Raporu</h1><table>';
 foreach(array_slice($meta,1) as $row)$html.='<tr><td>'.$escape($row[0]).'</td><td>'.$escape($row[1]).'</td></tr>';$html.='</table><p>Yalnız onaylı/yayınlanmış sonuçlar. Öğrenci kimlikleri dışa aktarılmaz.</p>';
 foreach($sheets as $index=>$sheet){$headers=$sheet['rows'][$sheet['header']-1];$bodyRows=array_slice($sheet['rows'],$sheet['header']);$html.='<div class="section"><h2>'.$escape($sheet['name']).'</h2><table><thead><tr>';foreach($headers as $head)$html.='<th>'.$escape($head).'</th>';$html.='</tr></thead><tbody>';foreach($bodyRows as $row){$html.='<tr>';foreach($headers as $column=>$_)$html.='<td>'.$escape($row[$column]??null).'</td>';$html.='</tr>';}if(!$bodyRows)$html.='<tr><td colspan="'.count($headers).'">Bu bölümde kayıt yok.</td></tr>';$html.='</tbody></table></div>';}
 $html.='</body></html>';$options=new Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->setChroot(dirname(__DIR__).'/vendor/dompdf');$pdf=new Dompdf\Dompdf($options);$pdf->setPaper('A4','landscape');$pdf->loadHtml($html,'UTF-8');$pdf->render();$bytes=$pdf->output();$mime='application/pdf';$ext='pdf';
}
header('Content-Type: '.$mime);header('Content-Disposition: attachment; filename="bmu-donem-sonu-'.$selectedId.'.'.$ext.'"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($bytes));echo $bytes;exit;
