# Selçuk Üniversitesi Dijital Sınav Sistemi

PHP ve MariaDB tabanlı sınav, not ve öğrenme çıktısı yönetim uygulaması. Dekanlık, bölüm başkanlığı, öğretmen ve yardımcı öğretim elemanı görevleri ayrı yetkilerle çalışır. Sınav hazırlama, not girişi, çıktı eşleştirme, analiz ve rapor ekranları bulunur.

## İçerik

- `dean/`, `management/`, `teacher/`, `student/`: rol ve iş akışı kodu
- `assets/`: arayüz dosyaları
- `config/`: uygulama ayarları ve servisler; gerçek anahtarlar burada tutulmaz
- `database/schema-current.sql`: boş veritabanı şeması; öğrenci ve not kayıtları içermez
- `database/upgrade-*.sql`: geliştirme sürecindeki şema değişiklikleri
- `docs/dekanlik-kullanim-kilavuzu.pdf`: dekanlık kullanım kılavuzu
- `vendor/`: uygulamanın kullandığı PDF bağımlılıkları

## Yerel kurulum

1. PHP 8.2+ ve MariaDB/MySQL içeren bir web sunucusu hazırlayın. PHP `mysqli`, `mbstring`, `curl`, `zip` ve `gd` uzantıları etkin olmalıdır.
2. Boş bir `universite_sinav` veritabanı açıp `database/schema-current.sql` dosyasını **yalnız boş veritabanına** içe aktarın. Bu dosya `DROP TABLE` komutları içerdiği için mevcut veritabanında çalıştırılmamalıdır.
3. Projeyi web kökünde `bmu` dizinine yerleştirin. Veritabanı bağlantısını `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` ortam değişkenleriyle veya web kökü dışındaki `bmu-private/database.php` dosyasıyla ayarlayın.
4. Giriş hesapları ve fakülte/bölüm yetkileri kuruluma ayrıca tanımlanmalıdır. Boş şema demo hesap ya da gerçek öğrenci verisi içermez.
5. AI özellikleri için Gemini anahtarını yalnız sunucunun özel ayar alanında tutun. Anahtar olmadan temel sınav ve rapor iş akışları kullanılabilir.

Bu depo gerçek kullanıcı şifrelerini, API anahtarlarını, yüklenen sınav dosyalarını, öğrenci kayıtlarını, notları ve veritabanı yedeklerini içermez. Yerel `http://localhost/bmu/` geliştirme adresidir; canlı adres kurulum ortamına göre belirlenir.
