<?php
declare(strict_types=1);
require __DIR__.'/term-results-report-data.php';
if (!$selected) { http_response_code(404); exit('Erişilebilir ders bulunamadı.'); }

$date=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('d.m.Y H:i');
$termTitle=$selected['code'].' '.$selected['name'].' · '.termLabel($selected);
$meta=[
 ['DÖNEM SONU DERS DEĞERLENDİRME RAPORU'],
 ['Ders / dönem / şube',$termTitle],
 ['Akademik yıl / dönem',$selected['academic_year'].' / '.(['fall'=>'Güz','spring'=>'Bahar','summer'=>'Yaz'][$selected['semester']])],
 ['Rapor türü','Dönem sonu ders değerlendirmesi ve dönem karşılaştırması'],
 ['Fakülte',$selected['faculty_name']??'—'],
 ['Bölüm',$selected['department_name']??'—'],
 ['Öğretim elemanı',$selected['teacher_name']],
 ['Rapor tarihi',$date],
 ['Kapsam','Yalnız erişim yetkisi bulunan aynı dersin dönem ve şubeleri'],
];
$sheets=[];
function termSheet(string $name,array $headers,array $rows,?array $weights=null):void {
 global $meta,$sheets;
 $sheets[]=['name'=>$name,'header'=>count($meta)+1,'rows'=>array_merge($meta,[$headers],$rows),'weights'=>$weights??array_fill(0,count($headers),1)];
}
termSheet('Genel Özet',['Gösterge','Değer'],[
 ['Kayıtlı',$summary['enrolled']],['Tamamlanan',$summary['complete']],['Eksik not',$summary['missing']],['Muaf',$summary['exempt']],
 ['CC ve üstü',$summary['passed']],['DC şartlı',$summary['conditional']],['FF / F başarısız',$summary['failed']],
 ['Ortalama',$summary['mean']],['En düşük',$summary['min']],['En yüksek',$summary['max']],
 ['CC ve üstü oranı (%)',$summary['pass_rate']],['Tamamlanma oranı (%)',$summary['completion_rate']],
],[40,60]);
$weights=[];foreach($planWeights as $key=>$value)$weights[]=[examTypes()[$key]??$key,(float)$value];
termSheet('Değerlendirme Planı',['Bileşen','Ağırlık (%)'],$weights,[55,45]);
$letters=[];foreach($summary['letters'] as $letter=>$count)$letters[]=[$letter,$count];
termSheet('Harf Dağılımı',['Harf notu','Öğrenci sayısı'],$letters,[50,50]);
$studentRows=[];foreach($rows as $index=>$row){$result=$row['combined'];$studentRows[]=[
 sprintf('Öğrenci %03d',$index+1),$row['midterm'],$row['final'],$row['resit'],$row['project'],$row['homework'],$row['practical'],$row['quiz'],
 $result['source']??'—',$result['score'],$result['letter']??'—',$result['state'],
 ];}
termSheet('Anonim Öğrenci Sonuçları',['Öğrenci','Vize','Final','Bütünleme','Proje','Ödev','Uygulama','Kısa sınav','Kaynak','Başarı notu','Harf','Durum'],$studentRows);
$comparisonRows=[];foreach($comparison as $offering){$s=$offering['summary'];$comparisonRows[]=[
 termLabel($offering).((int)$offering['id']===$selectedId?' (seçili)':''),$s['enrolled'],$s['complete'],$s['missing'],$s['exempt'],$s['completion_rate'],
 $s['mean'],$s['mean']!==null&&$summary['mean']!==null?$s['mean']-$summary['mean']:null,
 $s['pass_rate'],$s['pass_rate']!==null&&$summary['pass_rate']!==null?$s['pass_rate']-$summary['pass_rate']:null,$s['conditional'],$s['failed'],
 ];}
termSheet('Dönem Karşılaştırması',['Dönem / şube','Kayıtlı','Tamamlanan','Eksik','Muaf','Tamamlanma (%)','Ortalama','Ort. farkı','CC+ (%)','Fark (yp)','DC','FF/F'],$comparisonRows);
$outcomeRows=[];foreach($comparison as $offering){$otherId=(int)$offering['id'];if($otherId===$selectedId)continue;
 $current=$outcomeSnapshots[$selectedId]??null;$previous=$outcomeSnapshots[$otherId]??null;$label=termLabel($offering);
 if(!$current||!$previous){$outcomeRows[]=[$label,'Karşılaştırılamıyor','—','—','—','Dönemlerden birinde sabit çıktı sürümü yok'];continue;}
 $versions='Seçili #'.$current['version'].' / karşı #'.$previous['version'];
 if($current['multiple_versions']||$previous['multiple_versions'])$versions.='; birden çok sınav sürümü var, son sürümler karşılaştırıldı';
 $diff=$outcomeDifferences[$otherId];if(!array_filter($diff)){$outcomeRows[]=[$label,'Aynı','—','—','—',$versions];continue;}
 foreach($diff['changed'] as $item)$outcomeRows[]=[$label,'Tanım değişti',$item['code'],$item['old'],$item['new'],$versions];
 foreach($diff['added'] as $item)$outcomeRows[]=[$label,'Eklendi',$item['code'],'—',$item['new'],$versions];
 foreach($diff['removed'] as $item)$outcomeRows[]=[$label,'Kaldırıldı',$item['code'],$item['old'],'—',$versions];
}
termSheet('Çıktı Tanımı Değişiklikleri',['Dönem / şube','Durum','Çıktı kodu','Önceki tanım','Seçili tanım','Sürüm bilgisi'],$outcomeRows,[15,12,10,25,25,13]);
termSheet('Yöntem',['Konu','Açıklama'],[
 ['Not kaynağı','Yalnızca onaylı/yayınlanmış notlar kullanılır. İlk yayında sabitlenen ders kuralları ve harf sınırları uygulanır.'],
 ['Bütünleme','Onaylı bütünleme finalin yerini alır; daha düşük olsa da geçerlidir.'],
 ['Payda','Ortalama ve CC+ oranında yalnız tamamlanan, muaf olmayan öğrenciler sayılır. Eksik not sıfır sayılmaz; F devamsızlık 0 puandır.'],
 ['Karşılaştırma','Aynı dersin dönem/şubeleri ayrı gösterilir. Farklar seçili döneme göredir; oran farkı yüzde puandır. Farklı öğrenci grupları nedeniyle neden çıkarımı yapılmaz.'],
 ['Çıktı tanımları','Sınavlarda sabitlenmiş son çıktı sürümleri karşılaştırılır. Sürüm yoksa fark hesaplanmaz.'],
 ['Gizlilik','Bireysel sonuçlar rapora özgü anonim sıra koduyla gösterilir; ad ve öğrenci numarası bulunmaz.'],
 ['Tarih','Rapor indirme anındaki onaylı kayıtları yansıtır; indirme notları değiştirmez.'],
],[25,75]);
