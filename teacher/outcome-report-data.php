<?php
declare(strict_types=1);
require_once __DIR__.'/outcome-statistics.php';
$binding=$assessment['binding'];$snapshot=$assessment['snapshot'];$thresholdSetting=$assessment['setting'];$threshold=(int)($thresholdSetting['threshold_basis']??6000)/100;$links=$assessment['links'];
$outcomeReport=$assessment['outcome_report']??outcomeStatistics($snapshot['outcomes']??[],$links,$questions,$records,$threshold);
$outcomeRows=[];foreach($outcomeReport['items'] as $item)$outcomeRows[]=[$item['code'],$item['description'],implode(', ',$item['questions'])?:'—',$item['max'],$item['max']>0?$item['mean']:'Ölçülmedi',$item['max']>0&&$outcomeReport['n']?$item['reached'].' / '.$outcomeReport['n']:'—',$item['max']>0?$item['reached_rate']:'Ölçülmedi',$item['status']];
addReportSheet('Çıktı Sınıf Başarısı',['Çıktı','Açıklama','Sorular','Azami puan','Ortalama (%)','Eşiğe ulaşan','Ulaşma (%)','Durum'],$outcomeRows);
$sheets[count($sheets)-1]['weights']=[8,30,9,10,11,10,10,12];
$outcomeStudents=[];foreach($outcomeReport['students'] as $i=>$student)foreach($student['cells'] as $oid=>$cell)$outcomeStudents[]=['Öğrenci '.str_pad((string)($i+1),3,'0',STR_PAD_LEFT),$outcomeReport['items'][$oid]['code'],$cell['earned']??'Ölçülmedi',$cell['max'],$cell['rate']??'Ölçülmedi',$cell['status']];
addReportSheet('Çıktı Öğrenci Başarısı',['Anonim öğrenci','Çıktı','Kazanılan puan','Azami puan','Başarı (%)','Durum'],$outcomeStudents);
addReportSheet('Çıktı Yöntemi',['Konu','Değer / açıklama'],[
 ['Kapsam',$binding?'Sabit çıktı kopyasıyla sınav bazlı analiz. Dersin tüm dönem başarısı veya geçme kararı değildir.':'Bu sınava çıktı sürümü bağlanmamış; çıktı başarısı hesaplanamaz.'],
 ['Sabit çıktı sürümü',$binding?'#'.$binding['version_id']:'Bağlanmamış'],
 ['Başarı eşiği (%)',$threshold],['Eşik sürümü',$thresholdSetting?(int)$thresholdSetting['revision']:0],['Eşik kaydı',$thresholdSetting?$thresholdSetting['updated_at']:'Başlangıç değeri (%60)'],
 ['Veri kaynağı',$analysisId?'Test analizi #'.$analysisId:'Sınav #'.$examId],['Rapor tarihi',$date],['Geçmiş kopyası',!empty($historyContext)?'#'.$historyContext['id'].' / '.$historyContext['created_at']:'Taslak / güncel veri'],
 ['Hesaplanan öğrenci',$outcomeReport['n']],['Eşleştirilmemiş aktif soru',$outcomeReport['unmapped']],['İptal soru',$outcomeReport['cancelled']],
 ['Puan payı','Kazanılan çıktı puanı = soru puanı × çıktı payı toplamı; azami çıktı puanı aynı paylarla hesaplanır. Soru payları toplamı %100; birincil/ikincil etiketi ayrıca puan eklemez.'],
 ['Başarı','Kazanılan / azami × 100. Sınıf başarısı uygun öğrencilerin çıktı yüzdelerinin ortalamasıdır. Eşiğe ulaşan öğrenci oranı ayrı gösterilir.'],
 ['Durum','Yuvarlanmamış başarı eşiğe eşit veya büyükse Yeterli, küçükse Eksik. Ölçen aktif soru yoksa Ölçülmedi; uygun öğrenci yoksa Yetersiz veri.'],
 ['İptal sorular','Tam puan verilmiş olsa bile çıktı hesabına katılmaz.'],
 ['Öğrenci kodları','Bu raporun Öğrenci Sonuçları bölümüyle aynı sıra kodlarıdır; kimlik bilgileri dışa aktarılmaz.'],
 ['Zaman kapsamı','Kesinleştirilmiş rapor sabit tarihsel kopyayı kullanır; sonraki eşik ve kural değişiklikleri uygulanmaz. Taslak raporlar güncel verileri kullanır.']
]);
