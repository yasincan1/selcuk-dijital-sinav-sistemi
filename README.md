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
    A[Rol ile giriş] --> B[Ders ve sınav seçimi]
    B --> C[Test / klasik / karma yapı]
    C --> D[Öğrenci listesi ve soru bilgileri]
    D --> E[Optik sonuç veya not girişi]
    E --> F[Soru–çıktı eşleştirme]
    F --> G[Analiz ve raporlar]
    G --> H[Not onayı ve yayınlama]
    H --> I[Dönem sonu ve geçmiş karşılaştırması]
```

Sınav türüne göre orta adımlar değişir: testte optik okuyucu sonuçları ve cevap anahtarı; açık uçluda soru bazlı veya toplam puan; karma sınavda test cevaplarıyla klasik soru puanları birlikte kullanılır. Öğrenci listesi aynı ders ve dönem için kayıtlıysa sonraki sınavda yeniden kullanılabilir.

## Roller ve yetkiler

| Rol | Başlıca görevleri |
| --- | --- |
| **Dekanlık** | Bölümler, bölüm başkanları ve akademik dönemler; not kuralları; optik şablonlar; işlem ve hata kayıtları. |
| **Bölüm başkanı** | Yetkili olduğu bölümde akademik yönetim, ders atamaları, Bologna ders ve çıktı bilgileri, kullanıcı yönetimi ve bölüm raporları. |
| **Öğretim elemanı** | Kendi ders ve sınavları, öğrenci listeleri, notlar, öğrenme çıktısı eşleştirmeleri, analizler ve dönem sonu sonuçları. |
| **Yardımcı öğretim elemanı** | Yalnız kendisine verilen ders ve işlem yetkileri kapsamında öğretmene destek. |

Ekranlar rol ve ders kapsamına göre açılır. Bölüm başkanı başka bölümün, öğretmen de yetkili olmadığı dersin verilerine erişmemelidir. Yetki kontrolleri arayüzün yanı sıra sunucu tarafında uygulanır.

## Modüller

### Sınav hazırlığı ve notlandırma

- **Test:** Soru sayısı, cevap anahtarı, kitapçık ve puan kuralları; optik okuyucu dosyası ile sınıf listesini eşleştirme; boş ve çift işaretli cevapları inceleme.
- **Açık uçlu:** Soru ve azami puanları tanımlama; öğrenciye soru soru puan veya yalnız toplam not girme; uygun dosyadan toplu not içe aktarma.
- **Karma:** Test cevapları ile klasik soru puanlarını aynı sınavda değerlendirme.
- **Not iş akışı:** Önizleme, düzeltme, onaylama ve yayınlama. Yayınlanmış sonuçlar dönem sonu hesaplarında kullanılır.
- **Soru bankası:** Tekrar kullanılan soruları geçmiş sınav sorularına bağlayıp yayımlanmış başarı geçmişini izleme.

### Öğrenme çıktıları ve yapay zekâ

- Bologna ders bilgileri ve öğrenme çıktıları sürümlenerek saklanır; yeni sürümler önceki sınavların bağlandığı sürümü değiştirmez.
- Sorular ders öğrenme çıktılarıyla **elle** eşleştirilebilir. Uygun akışlarda Gemini soru ayrıştırma veya eşleştirme önerileri sunabilir; öğretmen öneriyi inceler ve düzenler.
- Başarı verilerinden soru ve çıktı düzeyinde iyileştirme önerileri hazırlanır. Öğretmen değerlendirmesini kaydedebilir; Gemini ile farklı taslak istemek isteğe bağlıdır.
- AI özelliği için sunucu anahtarı ve ilgili ekranda açık aktarım onayı gerekir. AI hizmeti kullanılamadığında elle yürütülen temel akışlar devam eder.

### Analiz ve raporlama

- Sınıfın ortalama, medyan, dağılım ve başarı göstergeleri.
- Öğrenci performansı, soru başarısı ve öğrenme çıktısı sonuçları.
- Ders planındaki ağırlıklara göre dönem sonu hesapları ve geçmiş dönem karşılaştırması.
- Yetki kapsamına göre bölüm ve fakülte raporları; uygun ekranlarda yazdırma, Excel ve PDF çıktıları.
- İşlem ve hata kayıtlarıyla değişikliklerin izlenmesi.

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

- [Dekanlık kullanım kılavuzu — PDF](docs/dekanlik-kullanim-kilavuzu.pdf)
- [Dekanlık kullanım kılavuzu — Word](docs/dekanlik-kullanim-kilavuzu.docx)
- [Dekanlık kullanım kılavuzu — Markdown](docs/dekanlik-kullanim-kilavuzu.md)

---

<div align="center">
  <strong>Selçuk Üniversitesi · Dijital Sınav Sistemi</strong><br>
  <sub>Sınav verisinden ölçülebilir öğrenme çıktısına.</sub>
</div>
