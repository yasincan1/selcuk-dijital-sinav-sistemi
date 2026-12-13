# Öğretmen Kullanım Kılavuzu

Selçuk Üniversitesi Dijital Sınav Sistemi — öğretim elemanı hesabı

## Bu hesapla ne yapılır?

Öğretmen, erişim yetkisi bulunan derslerde test, açık uçlu ve karma sınav oluşturur. Öğrenci listesini ve sınav verilerini kaydeder, notları kontrol eder, soruları öğrenme çıktılarıyla eşleştirir, analiz raporunu inceler ve notları yayımlar. Geçmiş sınavlar ile dönem sonu sonuçları sol menüden açılır.

| Menü | Kullanım amacı |
| --- | --- |
| Sınav hazırlığı | Ders seçme, yeni ders oluşturma, sınav türü seçme ve kayıtlı sınavı sürdürme |
| Geçmiş sınavlar | Ders, dönem ve sınav türüne göre arama; analiz ve kayıtlı sınav kâğıtlarını açma |
| Dönem sonu ve karşılaştırma | Yayınlanmış notların ağırlıklı dönem sonucu ve erişilebilen dönemlerin karşılaştırması |

**Bölüm başkanı olan öğretmende** ayrıca Akademik yönetim, Bologna ve ders çıktıları, Kullanıcı yönetimi ve Bölüm raporları görünür. Bu ekranlar yalnız yetkili olduğu bölüm için açılır; dekanlık görevleri öğretmen paneline eklenmez.

## 1. Giriş ve ders seçimi

1. `https://bmu.yasincanatici.com.tr/` adresini açın. Kurumsal e-posta adresinizi ve size verilen şifreyi girin.
   İlk girişte veya sıfırlama sonrasında yeni şifre belirlemeden ders ekranları açılmaz.
2. **Sınav hazırlığı** ekranında çalışacağınız dersi **Dersi aç** ile seçin. Dersler akademik dönemleriyle birlikte listelenir.
3. Kendi dersinizi oluşturmanız gerekiyorsa **Yeni ders oluştur** bölümünü açın; ders kodu, ders adı, bölüm ve dönemi seçip kaydedin. Başka bir öğretmenin kayıtlı dersini bu yolla üzerinize almazsınız.
4. Ders içindeki Vize, Final, Bütünleme veya **Dönem değerlendirme** bileşenini seçin. Kayıtlı sınav varsa **Sınavı aç**, yoksa **Yeni sınav oluştur** düğmesini kullanın.

![Öğretmen sınav hazırlığı ekranı](images/ogretmen-sinavlar.png)

Kullanıcı adı ve şifreyi kılavuza eklemeyin. Demo hesapları sunum sırasında ayrı paylaşın.

## 2. Yeni sınavı başlatma

**Yeni sınav oluştur** penceresinde **Çoktan seçmeli**, **Açık uçlu** veya **Karma** biçimini seçin. Soru sayısını burada girin ve **Başla** düğmesine basın. Karma sınavda en az bir test ve bir klasik soru bulunmalıdır. Soru sayısı ilerideki puan ve eşleştirme adımlarında yeniden istenmez.

**Çoktan seçmeli:** Optik okuyucu TXT dosyası, cevap anahtarı, kitapçıklar ve doğru şıklar kullanılır.

**Açık uçlu:** Öğretmen her sorunun azami puanını belirler; öğrenci puanlarını elle veya dosyadan girer.

**Karma:** Test cevapları ve klasik soru puanları birlikte kullanılır. Her sorunun türü ve azami puanı, test sorularının da doğru şıkkı belirlenir.

Sınav kağıdını daha sonra öğrenme çıktıları adımında yükleyebilirsiniz. Açık uçlu ve karma puan dağılımı ekranlarında soru metnini yeniden yazmanız gerekmez.

## 3. Çoktan seçmeli sınav akışı

1. **Dosyaları yükle:** Optik okuyucu çıktısını TXT olarak seçin. Dersin kayıtlı sınıf listesi varsa onu kullanın; yoksa TXT veya XLSX sınıf listesi yükleyin. Excel dosyasında sayfa ve sütun ayarlarını kontrol edin.
2. **Cevap anahtarı:** Kitapçık sayısını, A kitapçığının doğru şıklarını ve varsa B/C/D kitapçıklarının cevaplarını girin. Birden fazla doğru şık kabul edilecekse ilgili seçeneği işaretleyin. Çift işaretli cevapların nasıl ele alınacağını seçin.
   Optik şablonda anahtar satırı tanımlıysa TXT dosyasından anahtarı önizleyip onaylayabilirsiniz. Dosyadaki anahtar, onaylanan anahtarla çelişirse puanlama başlamaz.
3. **Öğrenci eşleştirme:** Optik numaralarını sınıf listesiyle karşılaştırın. Kesin eşleşenler otomatik gösterilir; şüpheli veya eşleşmeyen satırları inceleyip doğru öğrenciye bağlayın.
4. **Not düzenleme:** Ham puanları ve gerekiyorsa bonusları kontrol edin. Bonus değişikliğinde istenen gerekçeyi girin. Öğrenci listesinde sonuçları gözden geçirip sonraki adıma geçin.
5. **Sınav kâğıdı ve öğrenme çıktıları:** **API ile eşleştir** veya **Elle eşleştir** seçeneğini kullanın. Her soru en az bir öğrenme çıktısına bağlandıktan sonra matrisi onaylayın.

Optik dosyasındaki öğrenci numarası, boş cevap, çift işaret ve kitapçık uyuşmazlıklarını özellikle kontrol edin. Şüpheli satırlar çözülmeden sonraki adıma geçilemez.

## 4. Açık uçlu ve karma sınav akışı

1. **Dosyaları yükle:** Dersin kayıtlı sınıf listesini seçin veya TXT/XLSX listesi yükleyin.
2. **Soru ve puan dağılımı:** Açık uçluda soru numarası ve azami puanları; karmada ayrıca her sorunun **Test/Klasik** türünü ve test sorularının doğru şıklarını seçin. Puanların toplamı **100** olmalıdır. Soru metni alanı yoktur.
3. **Öğrenci notları:** Öğrenci satırına basınca not düzenleyicisi aynı sayfada açılır. Açık uçluda soru soru puan veya yalnız toplam not girebilirsiniz. Karma sınavda test cevabını ve klasik soru puanını girin. **Dosyadan toplu puan yükle** alanı TXT/XLSX aktarımını ve kaydetmeden önce önizlemeyi sunar.
4. **Sınav kâğıdı ve öğrenme çıktıları:** Testteki gibi **API ile eşleştir** ve **Elle eşleştir** kartları bulunur. Seçtiğiniz yöntemde soru–çıktı matrisi üzerinden bağlantıları kontrol edip analize geçin.

Notu kaydettikten sonra öğrenci satırında **Kaydedildi** durumu görünür. Yalnız toplam not girilen açık uçlu kayıtlar genel puan analizine katılır; soru puanı bulunmadığı için soru ve çıktı başarısı hesabına katılmaz.

## 5. Öğrenme çıktıları eşleştirmesi

**Elle eşleştir** seçeneğinde matrisin satırları dersin Bologna öğrenme çıktıları, sütunları sınav sorularıdır. Bir soruya birden fazla çıktı işaretleyebilirsiniz; yeni elle bağlantılarda soru puanı seçilen çıktılar arasında eşit paylaşılır ve listedeki ilk seçili çıktı birincil olur. Her soru için en az bir kutu işaretleyip onay kutusunu seçin.

**API ile eşleştir** seçeneğinde PDF veya DOCX sınav kâğıdını yükleyin. Aktarım onayını işaretleyip **API ile soruları eşleştir** düğmesine basın. İşlem sürerken düğme yükleniyor durumunu gösterir. Oluşan öneriler matriste işaretli gelir; kutuları değiştirebilir, soru metinleri ve kısa gerekçeleri ayrıca inceleyebilirsiniz. AI önerisi kendiliğinden kesinleşmez; öğretmen matris üzerinden onaylar. API kullanılamıyorsa elle eşleştirme yolunu kullanın.

Yüklemeden önce sınav kâğıdını kişisel veri açısından kontrol edin. AI aktarımı için ekrandaki açık onay gerekir.

## 6. Analiz, not onayı ve yayınlama

Eşleştirme kaydedilince **Sınav Başarı Analiz Raporu** açılır. Genel göstergeleri, öğrenci performansını, puan dağılımını, soru başarılarını, öğrenme çıktısı sonuçlarını ve iyileştirme önerilerini inceleyin. Yüksek, orta ve düşük başarı örnekleri kayıtlı cevaplara dayanan özetlerdir; taranmış fiziksel kağıt değildir.

![Öğretmen sınav analiz raporu](images/ogretmen-analiz.png)

Örnek cevap kâğıtlarında grup başına 1, 2, 3, 5 veya 10 gerçek kayıt gösterebilir ve seçilen kayıtların soru cevaplarını CSV olarak indirebilirsiniz.

Notlar doğruysa raporun üstündeki **Notları onayla ve yayımla** düğmesini kullanın. Yayınlanan notlar dönem sonu hesabına girer. Analizi **Yazdır**, **Excel indir** ve **PDF indir** seçenekleriyle dışa aktarabilirsiniz.

**Bölüm başkanlığına gönderim** ayrı bir adımdır. Rapor taslakken yalnız siz görürsünüz. **Raporu gönder** düğmesi o anki sürümü başkana açar. Başkan revizyon isterse değerlendirmeyi güncelleyip **Yeni sürümü gönder** düğmesini kullanın; eski sürüm saklanır.

## 7. Ders planı ve genel değerlendirme

**Dönem sonu ve karşılaştırma** sayfasında vize ve final ana ağırlıklarını, her grubun sınav/proje/ödev/uygulama/quiz iç ağırlıklarını belirleyin. Ana toplam ve her grup toplamı ayrı ayrı %100 olmalıdır. Yayınlanmış notların sabitlenen kural sürümü değişmez. Genel değerlendirmeyi elle yazabilir veya anonim toplu ölçümlerle Gemini taslağı oluşturup düzenleyerek kaydedebilirsiniz. Gemini erişilemezse elle yazmaya devam edin.

**İyileştirme önerileri** bölümünde sayısal kanıtı ve eşleşen çıktıyı kontrol edin. Uygun önerileri tek tek veya topluca kabul edin; gerekiyorsa öğretmen değerlendirmesini düzenleyip kaydedin. Bu değerlendirme notların yerine geçmez.

## 8. Geçmiş sınavlar ve dönem sonu

**Geçmiş sınavlar** sayfasında ders, akademik dönem ve sınav türü filtreleri bulunur. **Analizi aç** ile rapora dönün. **Sınav kâğıdı** düğmesi kayıtlı dosyaları aynı sayfada gösterir; varsa dosyayı buradan indirin. Kayıtlı ve henüz yayınlanmamış sınavı sürdürmek için ders ekranındaki **Sınavı aç** düğmesini kullanın.

**Dönem sonu ve karşılaştırma** sayfasında dönem/ders/şube seçip **Sonuçları göster** düğmesine basın. Yalnız yayınlanmış notlar hesaba katılır. Ağırlıklar dersin not kuralı sürümünden gelir; bütünleme varsa finalin yerine geçer. Eksik notlar sıfır sayılmaz. Aynı dersin erişebildiğiniz dönem ve şubelerini karşılaştırabilir, sonuçları Excel, PDF veya Word olarak indirebilirsiniz.

## Yetki ve veri sınırları

Öğretmen yalnız erişim yetkisi bulunan dersleri görür. Yardımcı öğretim elemanı, kendisine verilen ders ve işlem yetkisi kadar çalışır. Bölüm başkanı ek yönetim ekranlarında yalnız kendi bölümünün kayıtlarını görür. Kılavuzda gerçek öğrenci listesi, not, şifre veya API anahtarı bulunmaz.
