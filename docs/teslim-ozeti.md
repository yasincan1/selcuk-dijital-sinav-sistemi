# Son kontrol ve teslim özeti

Son kontrol tarihi: 14 Aralık 2026. Bu belge, öğretim elemanının ortak düzeltme listesine göre hazırlanmıştır. Canlı sistem temiz başlangıç verisiyle, demo ortamı ayrı veritabanıyla sunulur.

| Tespit edilen eksiklik | Yapılan düzeltme | Son durum |
| --- | --- | --- |
| Roller yalnız ekranda ayrılıyor, doğrudan istekler yeterince sınırlandırılmıyor. | Dekanlık, bölüm başkanı, öğretmen ve yardımcı için rol, fakülte, bölüm ve ders kapsamı sunucuda denetleniyor. | Kod ve yerel yetki kontrolleri tamamlandı; canlıda başlangıç hesapları sınandı. |
| İlk ve sıfırlanan şifreler kalıcı kullanılabiliyor. | Geçici şifreli hesaplara ilk girişte şifre değiştirme zorunluluğu eklendi. | Canlı dekanlık ve bölüm başkanı hesabında yönlendirme doğrulandı. |
| Cevap anahtarı yolları farklı onay süreçlerine giriyor. | Manuel, AI ve optik anahtar satırı aynı öğretmen önizleme ve onay akışında toplandı; eksik veya çelişkili anahtar puanlamayı durduruyor. | Uygulandı; üç yolun canlı örnek işlemleri demo videosunda gösterilecek. |
| AI erişilemeyince işlem kesiliyor veya anahtar kaynakta saklanıyor. | AI anahtarı sunucu yapılandırmasına ayrıldı; soru ayrıştırma ve çıktı eşleştirmede manuel yol korundu. | Manuel yol kullanılabilir. Harici Gemini servisinin erişilebilirliği ve kotası sunum anında değişebilir. |
| Bologna güncellemesi geçmiş sınav kayıtlarını etkileyebilir. | Ders ve çıktı sürümleriyle değişiklik önizlemesi kullanılıyor; sınav eşleştirmesi sabit çıktı kopyasına bağlanıyor. | Uygulandı; kurum Bologna kaynağının erişimi ayrıca doğrulanmalı. |
| Başarı düzeylerinden yalnız birer öğrenci gösteriliyor. | Öğretmen yüksek, orta ve düşük başarı grupları için örnek sayısını seçebiliyor; kayıtlı cevap ve puan özetleri rapora giriyor. | Uygulandı. Fiziksel taranmış kâğıt görüntüsü sunulmuyor. |
| Proje, ödev, quiz ve bonus ana sınav ağırlığını bozabiliyor. | Grup içi yüzdeler ayrı tanımlanıyor, toplamları denetleniyor; bonus ayrı ekleniyor ve sonuç 100 ile sınırlandırılıyor. | Uygulandı; yayımlanmış sonuçların kural sürümü korunuyor. |
| İşlem kaydı kapsamı ve görünürlüğü belirsiz. | Önemli işlemler kullanıcı ve kapsam bilgisiyle kaydediliyor; rol ve ders/bölüm kapsamına göre filtrelenip indirilebiliyor. | Uygulandı; kurumun saklama ve imha politikası ayrıca gereklidir. |
| A/B kitapçığında soru ve şık sırası farklı olabiliyor. | Kitapçık eşleme ve öğretmen onayı eklendi; analiz aynı soruyu ortak soru olarak ele alıyor. | Uygulandı; farklı sıra ve boş/çift işaret senaryoları yerel kabulde denendi. |
| Sınavın tamamına yönelik değerlendirme yok. | Toplu sayısal sonuçlara dayalı AI taslağı ve öğretmenin düzenleme veya kendi metnini yazma yolu eklendi. | Uygulandı; dış AI servisi çalışmasa manuel değerlendirme devam eder. |
| Taslak rapor erken bölüm başkanlığına açılıyor. | Not yayını ile rapor gönderimi ayrıldı; taslak, gönderildi ve revizyon istendi durumları ile sürüm geçmişi eklendi. | Uygulandı; başkan yalnız gönderilen sürümü görür. |
| Teknik sistem yöneticisi rolü. | Zorunlu olmayan bu ek rol mevcut kapsamda açılmadı. | İsteğe bağlı; dekanlık ve bölüm başkanlığı başlangıç hesapları sağlandı. |

## Teslim bağlantıları

- Kaynak kod: <https://github.com/yasincan1/selcuk-dijital-sinav-sistemi>
- Temiz canlı sistem: <https://bmu.yasincanatici.com.tr/>
- Ayrı demo ortamı: <https://demo-bmu.yasincanatici.com.tr/> (HTTP isteği HTTPS'e yönleniyor; dört rolün girişinde ilk şifre değiştirme yönlendirmesi doğrulandı)
- Rol kılavuzları: Bu klasördeki dekanlık, bölüm başkanı, öğretmen ve yardımcı öğretmen PDF/Word belgeleri.

## Teslim öncesi açık kontrol

- Sesli video kullanıcı tarafından yerel uygulamada veya demo ortamında hazırlanacak; bağlantısı e-posta taslağına eklenecek.
- Dört rolün örnek işlem gösterimi videoda tamamlanacak.
- Geçici parolalar GitHub'a konmayacak; güvenli kanaldan iletilecek.
- Öğretmenin sağladığı kurumsal aydınlatma, veri saklama ve olay müdahale politikaları uygulamaya eklenmediğinden kurumsal KVKK uygunluğu iddia edilmiyor.
