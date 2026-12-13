<?php
declare(strict_types=1);
require __DIR__.'/analysis-data.php';
require_once __DIR__.'/sample-papers.php';
$count=max(1,min(10,(int)($_GET['sample_count']??1)));
$samples=representativePaperSets($records,$count);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="ornek-cevap-kagitlari.csv"');
header('Cache-Control: private, no-store');
$stream=fopen('php://output','wb');fwrite($stream,"\xEF\xBB\xBF");
$cell=static function($value):string{$text=(string)$value;return preg_match('/^[=+@\-\t\r]/u',$text)?"'".$text:$text;};
fputcsv($stream,['Başarı grubu','Örnek','Toplam puan','Soru','Öğrenci cevabı','Soru puanı','Azami puan'],';');
foreach(['high'=>'Yüksek','medium'=>'Orta','low'=>'Düşük'] as $band=>$label)foreach($samples[$band] as $order=>$sample){$record=$records[$sample['index']];foreach($questions as $i=>$question)fputcsv($stream,[$label,$order+1,number_format((float)$record['score'],2,',',''),$question['number'],$cell($record['answers'][$i]??''),number_format((float)($record['points'][$i]??0),2,',',''),number_format((float)$question['max'],2,',','')],';');}
fclose($stream);
