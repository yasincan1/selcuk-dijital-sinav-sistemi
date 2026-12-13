# Dekanlık Kullanım Kılavuzu

Selçuk Üniversitesi Dijital Sınav Sistemi — dekanlık hesabı

## Bu hesapla ne yapılır?

Dekanlık hesabı, yetkili olduğu fakültenin akademik yapısını ve dönem ayarlarını yönetir. Bölüm tanımlama, bölüm başkanı atama, akademik dönem açma, not kurallarını ve optik dosya şablonlarını sürümleyerek kaydetme bu rolün temel işleridir. İşlem ve hata kayıtları aynı panelden izlenir.

| Menü | Kullanım amacı |
| --- | --- |
| Akademik yönetim | Bölümler, bölüm başkanları ve akademik dönemler |
| Not kuralları | Dönemlik sınav ağırlıkları, harf notu sınırları ve katsayılar |
| Optik şablonlar | Optik okuyucu dosyasının alan ve sütun düzeni |
| İşlem kayıtları | Yapılan değişikliklerin tarihi, kullanıcısı, gerekçesi ve önceki/yeni değerleri |
| Hata kayıtları | Uygulamada oluşan teknik hataların izlenmesi |

## 1. Giriş ve gezinme

1. `https://bmu.yasincanatici.com.tr/` adresini açın.
2. Dekanlık hesabının kurumsal e-posta adresini ve size verilen şifreyi yazıp **Giriş yap** düğmesine basın.
3. Sol menüden işlem yapacağınız sayfayı seçin. Sağ üstteki çıkış simgesi oturumu kapatır.

İlk girişte veya şifre sıfırlama sonrasında sistem yeni bir şifre belirlemenizi ister. Geçici şifreyle yönetim ekranları açılmaz.

Kullanıcı adı ve şifreyi kılavuz dosyasına yazmayın. Demo giriş bilgileri sunum sırasında ayrı ve geçici olarak paylaşılmalıdır.

## 2. Bölüm tanımlama

![Dekanlık akademik yönetim ekranı](images/dekan-akademik.png)

**Akademik yönetim → Bölümler** yolunu açın. Birden fazla fakülte yetkiniz varsa doğru fakülteyi seçin. **Bölüm adı** ve **İşlem gerekçesi** alanlarını doldurup **Bölümü kaydet** düğmesine basın. Yeni bölüm alt kısımdaki **Kayıtlı bölümler** listesinde görünür.

Listede bölümün yanındaki kaldırma düğmesi yalnız ilişkisiz kayıtlar için çalışır. Derse, kullanıcıya veya bölüm başkanına bağlı bir bölüm doğrudan kaldırılamaz.

## 3. Bölüm başkanı atama

**Akademik yönetim → Bölüm başkanları** sekmesine geçin. Bölümü ve etkin öğretim elemanını seçin; işlem gerekçesini yazıp **Başkan ata** düğmesine basın. **Kayıtlı bölüm başkanları** tablosunda sonucu kontrol edin. Mevcut başkanı değiştirmek için aynı bölümde yeni öğretim elemanını seçerek atamayı yeniden kaydedin.

## 4. Akademik dönem açma ve durumunu yönetme

**Akademik yönetim → Akademik dönemler** bölümünde akademik yılı `2026-2027` biçiminde girin, Güz/Bahar/Yaz yarıyılını seçin ve gerekçeyle **Yeni dönem aç** düğmesine basın. Dönem **Kayıtlı dönemler** tablosuna eklenir.

Bir dönemin durumunu değiştirmek için ilgili satırdaki **Durumu değiştir** düğmesini açın. Açık, Kapalı ve Arşiv seçeneklerinden birini seçip gerekçeyi yazarak kaydedin. Kapatma ve arşivleme sırasında sonuçlar sabitlenir; arşivlenmiş dönem yeniden açılamaz. Bu yüzden arşivleme öncesinde dönem sonuçlarını kontrol edin.

## 5. Not kurallarını kaydetme

![Dekanlık not kuralları ekranı](images/dekan-not-kurallari.png)

Sol menüden **Not kuralları** sayfasını açın. Dönemi ve yürürlük tarihini seçin. Vize, Final/Bütünleme, Proje, Ödev, Uygulama ve Kısa sınav ağırlıklarını girin; toplamları **%100** olmalıdır. Ardından harf notlarının alt sınırlarını ve katsayılarını kontrol edin. İşlem gerekçesini yazıp **Yeni kural sürümünü kaydet** düğmesine basın.

Kaydedilen kurallar alttaki **Kayıtlı sürümler** bölümünde tutulur. %0 ağırlıklı bileşen dönem başarı hesabını etkilemez. Bütünleme ayrı ağırlık almaz; finalin yerine geçer.

## 6. Optik dosya şablonu tanımlama

![Dekanlık optik şablon ekranı](images/dekan-optik.png)

**Optik şablonlar** sayfasında dönem, yürürlük tarihi ve şablon adını girin. Dosyanın yapısına göre **Ayraçlı sütunlar** veya **Sabit genişlikli alanlar** biçimini seçin. Ayraçlı dosyada ayırıcı işareti, öğrenci numarası ve ad-soyad sütunlarını, kitapçık sütununu ve ilk cevap sütununu belirtin. Kitapçık sütunu yoksa `0` girin. İlk satır başlıksa ilgili kutuyu işaretleyin. Sabit genişlikli dosyada alan uzunluklarını da doldurun.

Örnek optik dosyasındaki alan sırasıyla ekrandaki sütunları karşılaştırın. Gerekçeyi yazıp **Şablon sürümünü kaydet** düğmesine basın; eski sürümler **Şablon sürümleri** bölümünde kalır.

Dosyada cevap anahtarı satırı varsa **Anahtar satırı işareti** alanını doldurun. Örneğin öğrenci numarası sütununda `ANAHTAR` yazan satırın cevapları öğretmenin önizlemesine gelir. Anahtar bulunmazsa veya birden fazla satır varsa puanlama durur.

## 7. İşlem ve hata kayıtlarını inceleme

**İşlem kayıtları** ekranında başlangıç/bitiş tarihi ve işlem türüyle filtreleme yapabilirsiniz. Bir satırdaki **Değişiklik ayrıntısı** önceki ve yeni değerleri açar. **Hata kayıtları** ekranı da tarih ve hata türüne göre filtrelenir. Her iki görünüm CSV olarak indirilebilir; kişisel ve gizli alanlar maskelenir.

## Rol sınırı

Ders atamaları, Bologna ve ders çıktıları, kullanıcı yönetimi ile bölüm raporları bölüm başkanlığı ekranındadır. Dekanlık panelindeki işlemler yetkili fakülte kapsamıyla sınırlıdır.

