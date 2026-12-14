<div align="center">
  <img src="assets/selcuk-logo.png" alt="Selçuk Üniversitesi amblemi" width="86">

  # Dijital Sınav Sistemi

  **Sınav hazırlığından öğrenme çıktısı analizine uzanan akademik değerlendirme platformu**

  Selçuk Üniversitesi · Rol bazlı sınav, not ve raporlama uygulaması

  ![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
  ![MariaDB](https://img.shields.io/badge/MariaDB%20%2F%20MySQL-Veritaban%C4%B1-003545?logo=mariadb&logoColor=white)
  ![Sınav türleri](https://img.shields.io/badge/S%C4%B1nav-Test%20%7C%20Klasik%20%7C%20Karma-E6B800)
  ![Arayüz](https://img.shields.io/badge/Aray%C3%BCz-T%C3%BCrk%C3%A7e-1F6B50)
</div>

---

## İçindekiler

- [Proje ne yapıyor?](#proje-ne-yapıyor)
- [Uçtan uca iş akışı](#uçtan-uca-iş-akışı)
- [Sınav biçimlerine göre adımlar](#sınav-biçimlerine-göre-adımlar)
- [Roller ve yetkiler](#roller-ve-yetkiler)
- [Modüller](#modüller)
- [Teknik yapı](#teknik-yapı)
- [Kurulum](#kurulum)
- [Veri ve güvenlik](#veri-ve-güvenlik)
- [Belgeler](#belgeler)

## Proje ne yapıyor?

Dijital Sınav Sistemi; ders, sınav, öğrenci listesi, not ve öğrenme çıktısı verilerini aynı akışta yönetir. Öğretim elemanı test, açık uçlu veya karma sınav hazırlayabilir; sonuçları dosyadan ya da elle girebilir; soruları ders öğrenme çıktılarıyla eşleştirebilir. Analiz ekranları öğrenci, soru, çıktı ve dönem düzeyinde sonuçları gösterir. Yetkili yöneticiler akademik yapı, kurallar ve kayıtları kendi görev alanlarında yönetir.

> **Kapsam:** Bu depo uygulama kodunu ve **veri içermeyen** veritabanı şemasını paylaşır. Gerçek kullanıcı, öğrenci, sınav ve not kayıtları repoda bulunmaz.

## Uçtan uca iş akışı

```mermaid
flowchart LR
    A[Rol ile giriş] --> B[Kendi dersini oluştur veya ders seç]
    B --> C[Test / klasik / karma yapı]
    C --> D[Öğrenci listesi ve soru bilgileri]
    D --> E[Optik sonuç veya not girişi]
    E --> F[API önerisi veya elle çıktı matrisi]
    F --> G[Analiz ve raporlar]
    G --> H[Not onayı ve yayınlama]
    H --> I[Dönem sonu ve geçmiş karşılaştırması]
```

Sınav türüne göre orta adımlar değişir: testte optik okuyucu sonuçları ve cevap anahtarı; açık uçluda soru bazlı veya toplam puan; karma sınavda test cevaplarıyla klasik soru puanları birlikte kullanılır. Öğrenci listesi aynı ders ve dönem için kayıtlıysa sonraki sınavda yeniden kullanılabilir.

## Sınav biçimlerine göre adımlar

**Ortak başlangıç:** Öğretmen, yetkili olduğu dersi açar veya ders kodu, adı, bölüm ve dönemle kendi dersini oluşturur. Vize, Final, Bütünleme ya da dönem değerlendirme bileşenini seçer. Yeni sınavda biçim ve soru sayısı bir kez belirlenir.

| Adım | Çoktan seçmeli | Açık uçlu | Karma |
| --- | --- | --- | --- |
| Dosyalar | Optik TXT ve kayıtlı/yeni sınıf listesi | Kayıtlı/yeni sınıf listesi | Kayıtlı/yeni sınıf listesi |
| Sorular | Kitapçıklar ve cevap anahtarı | Her sorunun azami puanı | Soru türü, azami puan ve test sorusu için doğru şık |
| Öğrenciler | Optik numarasını sınıf listesiyle eşleştirme | Öğrenci satırında soru puanı veya toplam not; TXT/XLSX toplu aktarım | Test cevabı ve klasik soru puanı; TXT/XLSX toplu aktarım |
| Çıktılar | API önerisi veya elle matris | API önerisi veya elle matris | API önerisi veya elle matris |
| Sonuç | Analiz, not onayı ve yayınlama | Analiz, not onayı ve yayınlama | Analiz, not onayı ve yayınlama |

Sınav kâğıdı öğrenme çıktısı adımında PDF/DOCX olarak yüklenebilir. Açık uçlu ve karma soru dağılımında kâğıttaki soru metni yeniden yazılmaz. API ile eşleştirmede öneriler öğretmenin incelemesi için matriste gösterilir; öğretmen bağlantıları değiştirip onaylar. Elle eşleştirmede bir soru birden fazla çıktıya bağlanabilir.

Yayınlama öncesinde analizde genel göstergeler, öğrenci performansı, soru ve çıktı başarısı görülebilir. Yüksek, orta ve düşük başarı örnekleri kayıtlı cevapların özetidir; fiziksel cevap kâğıdı görüntüsü değildir. Geçmiş sınavlarda analiz ve kayıtlı sınav kâğıdı arşivi, dönem sonu ekranında yayınlanan notların ağırlıklı sonucu ve dönem karşılaştırması bulunur.

## Roller ve yetkiler

| Rol | Başlıca görevleri |
| --- | --- |
| **Dekanlık** | Bölümler, bölüm başkanları ve akademik dönemler; not kuralları; optik şablonlar; işlem ve hata kayıtları. |
| **Bölüm başkanı** | Yetkili olduğu bölümde akademik yönetim, ders atamaları, Bologna ders ve çıktı bilgileri, kullanıcı yönetimi ve bölüm raporları. |
| **Öğretim elemanı** | Kendi dersini oluşturma; yetkili olduğu ders ve sınavlar, öğrenci listeleri, notlar, öğrenme çıktısı eşleştirmeleri, analizler ve dönem sonu sonuçları. |
| **Yardımcı öğretim elemanı** | Yalnız kendisine verilen ders ve işlem yetkileri kapsamında öğretmene destek. |

Ekranlar rol ve ders kapsamına göre açılır. Bölüm başkanı başka bölümün, öğretmen de yetkili olmadığı dersin verilerine erişmemelidir. Yetki kontrolleri arayüzün yanı sıra sunucu tarafında uygulanır.

## Modüller

### Sınav hazırlığı ve notlandırma

- **Test:** Soru sayısı, cevap anahtarı, kitapçık ve puan kuralları; optik okuyucu dosyası ile sınıf listesini eşleştirme; boş ve çift işaretli cevapları inceleme.
- **Açık uçlu:** Soru ve azami puanları tanımlama; öğrenciye soru soru puan veya yalnız toplam not girme; uygun dosyadan toplu not içe aktarma.
- **Karma:** Test cevapları ile klasik soru puanlarını aynı sınavda değerlendirme.
- **Not iş akışı:** Önizleme, düzeltme, onaylama ve yayınlama. Yayınlanmış sonuçlar dönem sonu hesaplarında kullanılır.
- **Optik anahtar:** Şablonda isteğe bağlı anahtar satırı tanımlanır. Dosyadan okunan anahtar öğretmen önizlemesinde onaylanır; eksik veya çelişen anahtar puanlamayı durdurur.

### Öğrenme çıktıları ve yapay zekâ

- Bologna ders bilgileri ve öğrenme çıktıları sürümlenerek saklanır; yeni sürümler önceki sınavların bağlandığı sürümü değiştirmez.
- Test, açık uçlu ve karma akışlarında **API ile eşleştir** ve **Elle eşleştir** seçenekleri bulunur. Her iki yol soru–çıktı matrisiyle ilerler; AI önerileri öğretmen onayı olmadan kesinleşmez.
- Başarı verilerinden soru ve çıktı düzeyinde, sayısal kanıtı gösterilen iyileştirme önerileri hazırlanır. Öğretmen önerileri tek tek veya topluca kabul edebilir ve değerlendirmesini kaydedebilir.
- AI özelliği için sunucu anahtarı ve ilgili ekranda açık aktarım onayı gerekir. AI hizmeti kullanılamadığında elle yürütülen temel akışlar devam eder.

### Analiz ve raporlama

- Sınıfın ortalama, medyan, dağılım ve başarı göstergeleri.
- Öğrenci performansı, soru başarısı ve öğrenme çıktısı sonuçları.
- Kayıtlı cevaplara dayalı yüksek, orta ve düşük başarı örnekleri.
- Kayıtlı örneklerin sayısını seçme ve seçilen soru cevaplarını CSV olarak indirme.
- Vize/final ana grupları ve sınav, proje, ödev, uygulama, quiz grup içi ağırlıklarıyla dönem sonu hesabı. Her grubun toplamı %100'dür; yayımlanmış sonuçlar kendi kural sürümünü korur.
- Öğretmenin genel değerlendirme metni; isteğe bağlı, kimliksiz toplu verilerden AI taslağı. AI erişilemezse metin elle yazılır.
- Öğretmenin raporu bölüm başkanlığına sürümlü gönderimi ve revizyon isteği. Taslak başkanlıkta görünmez.
- Yetki kapsamına göre bölüm ve fakülte raporları; uygun ekranlarda yazdırma, Excel ve PDF çıktıları.
- İşlem ve hata kayıtlarıyla değişikliklerin izlenmesi.
- Rol ve bölüm/ders kapsamına göre filtrelenmiş işlem kayıtları ve CSV dışa aktarma.

> **Ölçüm ayrımı:** Yalnız toplam not girilen açık uçlu kayıtlar genel toplam istatistiklerine katılabilir. Soru puanı olmayan kayıtlar soru ve çıktı başarısı için veri oluşturmaz.

## Teknik yapı

| Katman | Kullanım |
| --- | --- |
| Sunucu | PHP 8.2+ |
| Veritabanı | MariaDB / MySQL, `mysqli` |
| Arayüz | Sunucuda oluşturulan PHP sayfaları, CSS ve JavaScript |
| AI | İsteğe bağlı Google Gemini entegrasyonu |
| Belge çıktısı | Projedeki `vendor/` bağımlılıklarıyla PDF ve Word işlemleri |

```text
assets/       CSS, JavaScript ve Selçuk amblemi
config/       Veritabanı, AI ve ortak uygulama servisleri
dean/         Dekanlık arayüzü
management/   Bölüm ve akademik yönetim
teacher/      Sınav, not, analiz ve öğretmen iş akışları
student/      Öğrenciye dönük sayfalar
database/     Boş şema ve şema yükseltme dosyaları
docs/         Kullanım kılavuzları
vendor/       Uygulamanın kullandığı belge bağımlılıkları
```

## Kurulum

### Gereksinimler

- PHP **8.2 veya üzeri**, MariaDB/MySQL ve PHP çalıştıran bir web sunucusu.
- Etkin PHP uzantıları: `mysqli`, `mbstring`, `curl`, `zip`, `gd`.
- Veritabanı oluşturma ve proje dosyalarını web köküne yerleştirme yetkisi.

### 1. Dosyaları yerleştir

Projeyi web kökündeki `bmu` klasörüne koy. Yerel XAMPP örneğinde yol `C:\xampp\htdocs\bmu`, uygulama adresi ise `http://localhost/bmu/` olur. Farklı sunucu düzeninde web kökünü ve yönlendirmeleri o ortama göre yapılandır.

### 2. Boş veritabanını oluştur

`universite_sinav` adında **yeni ve boş** bir veritabanı oluştur. Ardından [`database/schema-current.sql`](database/schema-current.sql) dosyasını içe aktar.

> **Dikkat:** Şema dosyası tablo yeniden oluşturma komutları içerir. Mevcut verisi olan bir veritabanında çalıştırma; önce ayrı bir yedek al ve boş veritabanı kullan.

`database/upgrade-*.sql` dosyaları geliştirme sürecindeki şema geçişleridir. Yeni kurulum için önce güncel boş şema kullanılır; yükseltme dosyaları rastgele sırayla çalıştırılmaz.

### 3. Veritabanı bağlantısını ayarla

Bağlantı için `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` ve `DB_PASSWORD` ortam değişkenlerini kullanabilirsin. Alternatif olarak [`config/database.php`](config/database.php) dosyasının okuduğu, **web kökü dışındaki** `bmu-private/database.php` özel yapılandırmasını oluştur.

Canlı ortamda ayrı veritabanı kullanıcısı ve güçlü şifre gerekir; uygulama canlı ayarlarda `root` veya boş şifreyle bağlantıyı reddeder. Özel yapılandırma, `.env` ve anahtar dosyalarını repoya ekleme.

### 4. Hesapları ve akademik yapıyı tanımla

Boş şemada demo kullanıcıları, gerçek öğrenci listeleri veya notlar yoktur. Kurulumdan sonra yetkili hesapları, fakülte/bölüm yapısını, akademik dönemleri ve gerekli ders ilişkilerini kendi ortamında oluştur. Kişisel verileri örnek SQL dosyası olarak repoya koyma.

### 5. İsteğe bağlı AI ayarı

Gemini kullanacaksan `GEMINI_API_KEY` ortam değişkenini yalnız sunucuda tanımla. Model seçimi `GEMINI_MODEL` ile değiştirilebilir. AI çağrılarında öğretmenin açık onayı ve belge kontrolü akışları bulunur; belge içindeki kişisel verilerin otomatik tespiti her içerik türünde kusursuz değildir.

## Veri ve güvenlik

**Bu depoya dahil edilenler:** Uygulama kaynak kodu, veri içermeyen şema, şema geçişleri ve kullanım belgeleri.

**Bu depoya dahil edilmeyenler:** Gerçek hesaplar ve şifreler, API anahtarları, öğrenci numaraları ve listeleri, notlar, yüklenen sınav kâğıtları, optik sonuç dosyaları, veritabanı yedekleri ve yerel özel yapılandırma.

`.gitignore` yerel veri ve sırların yanlışlıkla eklenmesini azaltır. Yeni dosya göndermeden önce `git status` ve değişiklikleri ayrıca gözden geçirmek gerekir. Bu depo bir **uygulama kaynağıdır**; canlı site dağıtımı veya kurumsal güvenlik uygunluğu, yalnız GitHub'a yüklenmiş olmasıyla tamamlanmış sayılmaz.

## Belgeler

[Son kontrol ve teslim özeti](docs/teslim-ozeti.md)

### Dekanlık kullanım kılavuzu

[PDF](docs/dekanlik-kullanim-kilavuzu.pdf) · [Word](docs/dekanlik-kullanim-kilavuzu.docx) · [Markdown](docs/dekanlik-kullanim-kilavuzu.md)

### Öğretmen kullanım kılavuzu

[PDF](docs/ogretmen-kullanim-kilavuzu.pdf) · [Word](docs/ogretmen-kullanim-kilavuzu.docx) · [Markdown](docs/ogretmen-kullanim-kilavuzu.md)

### Bölüm başkanı kullanım kılavuzu

[PDF](docs/bolum-baskani-kullanim-kilavuzu.pdf) · [Word](docs/bolum-baskani-kullanim-kilavuzu.docx) · [Markdown](docs/bolum-baskani-kullanim-kilavuzu.md)

### Yardımcı öğretim elemanı kullanım kılavuzu

[PDF](docs/yardimci-ogretmen-kullanim-kilavuzu.pdf) · [Word](docs/yardimci-ogretmen-kullanim-kilavuzu.docx) · [Markdown](docs/yardimci-ogretmen-kullanim-kilavuzu.md)

Kılavuzlarda gerçek uygulama ekran görüntüleri kullanılır; şifre ve öğrenci verisi yer almaz.

---

<div align="center">
  <strong>Selçuk Üniversitesi · Dijital Sınav Sistemi</strong><br>
  <sub>Sınav verisinden ölçülebilir öğrenme çıktısına.</sub>
</div>
