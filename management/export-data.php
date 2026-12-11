<?php
require_once __DIR__.'/report-data.php';
$date=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->format('d.m.Y H:i');
$termTitle=$selectedTerm?$selectedTerm['academic_year'].' '.(['fall'=>'Güz','spring'=>'Bahar','summer'=>'Yaz'][$selectedTerm['semester']]):'Dönem yok';
$departmentName='Yetkili tüm bölümler';foreach($departments as $d)if((int)$d['id']===$department)$departmentName=$d['name'];
$meta=[['BÖLÜM VE FAKÜLTE BAŞARI RAPORU'],['Akademik dönem',$termTitle],['Fakülte filtresi',$faculty?$faculties[$faculty]:'Yetkili tüm fakülteler'],['Bölüm filtresi',$departmentName],['Yetki kapsamı',$isDean?'Dekanlık: yetkili tüm kapsam':'Yalnız başkanı olunan bölümler; fakülte toplamı kısmi olabilir'],['Sayım birimi','Öğrenci–ders kaydı; kredi ağırlıklı GANO değildir'],['Rapor tarihi',$date]];
$sheets=[];
function managementSheet(string $name,array $headers,array $rows,?array $weights=null):void{global $meta,$sheets;$sheets[]=['name'=>$name,'header'=>count($meta)+1,'rows'=>array_merge($meta,[$headers],$rows),'weights'=>$weights??array_merge([30],array_fill(0,count($headers)-1,70/max(1,count($headers)-1)))];}
managementSheet('Genel Özet',['Gösterge','Değer'],[['Ders/şube',count($offerings)],['Öğrenci-ders kaydı',$summary['enrolled']],['Tamamlanan',$summary['complete']],['Eksik',$summary['missing']],['Muaf',$summary['exempt']],['CC ve üstü',$summary['passed']],['DC şartlı',$summary['conditional']],['FF/F',$summary['failed']],['Ortalama',$summary['mean']],['CC+ oranı (%)',$summary['pass_rate']],['Tamamlanma (%)',$summary['completion_rate']]]);
function groupReport(string $label,array $groups):void{$coverage=[];$success=[];foreach($groups as $g){$s=$g['summary'];$coverage[]=[$g['name'],$g['course_count'],$g['offerings'],$s['enrolled'],$s['complete'],$s['missing'],$s['exempt'],$s['completion_rate']];$success[]=[$g['name'],$s['passed'],$s['conditional'],$s['failed'],$s['mean'],$s['pass_rate']];}managementSheet($label.' Kapsam',['Adı','Farklı ders','Ders/şube','Ders kaydı','Tamamlanan','Eksik','Muaf','Tamamlanma (%)'],$coverage);managementSheet($label.' Başarı',['Adı','CC+','DC','FF/F','Ortalama','CC+ (%)'],$success);}
groupReport('Fakülte',$facultyGroups);groupReport('Bölüm',$departmentGroups);
$coverage=[];$success=[];foreach($offerings as $o){$label=$o['faculty'].' / '.$o['department'].' / '.$o['code'].' '.$o['name'].' / '.$o['section'];$s=$o['summary'];$coverage[]=[$label,$s['enrolled'],$s['complete'],$s['missing'],$s['exempt'],$s['completion_rate']];$success[]=[$label,$s['passed'],$s['conditional'],$s['failed'],$s['mean'],$s['pass_rate']];}
managementSheet('Ders Kapsam',['Ders / bölüm / şube','Ders kaydı','Tamamlanan','Eksik','Muaf','Tamamlanma (%)'],$coverage,[45,11,11,11,11,11]);
managementSheet('Ders Başarı',['Ders / bölüm / şube','CC+','DC','FF/F','Ortalama','CC+ (%)'],$success,[45,11,11,11,11,11]);
$letters=[];foreach($summary['letters'] as $letter=>$n)$letters[]=[$letter,$n];managementSheet('Harf Dağılımı',['Harf','Ders kaydı sayısı'],$letters);
managementSheet('Yöntem',['Konu','Açıklama'],[
 ['Not kaynağı','Yalnızca onaylı/yayınlanmış sonuçlar. Dersin sürümlü not kuralları uygulanır; onaylı büt daha düşük olsa da finalin yerini alır. Başarı notu en yakın tam sayıya yuvarlanır.'],
 ['Payda','Ortalama ve CC+ oranı tamamlanan muaf olmayan ders kayıtları üzerinden hesaplanır. Eksik notlar sıfır değildir. F devamsızlık 0 puanla dahildir; DC şartlıdır ve CC+ sayılmaz.'],
 ['Toplama','Aynı öğrencinin farklı dersleri ayrı kayıttır. Bölüm ortalamalarının ortalaması alınmaz; tamamlanan kayıtlar havuzlanır. Kredi ağırlıklı GANO değildir.'],
 ['Tamamlanma','Tamamlanan / (kayıtlı - muaf) × 100. Payda 0 ise Yetersiz veri.'],
 ['Kapsam',$isDean?'Seçilen fakülte/bölüm filtreleri uygulanır.':'Yalnız başkanı olunan bölümler. Fakülte toplamları bu kısmi kapsamı temsil eder.'],
 ['Eksik kapsam','Bölüme bağlanmamış dersler dahil değildir. Seçimde ders yoksa boş rapor oluşur; başarı/başarısızlık varsayılmaz.'],
 ['Gizlilik','Öğrenci adı, numarası ve bireysel sonucu dışa aktarılmaz.'],
 ['Tarih','Dosya indirme anındaki kayıtları ve mevcut not kurallarını yansıtır. Sonraki yayınlar yeni indirmeyi değiştirebilir; dosya notları değiştirmez.'],
 ['Karşılaştırma','Farklı dersler, öğrenci grupları ve tamamlanma oranları nedeniyle sonuçlar tek başına kalite veya neden göstermez.']
]);
