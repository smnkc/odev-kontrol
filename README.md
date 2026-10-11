# 📚 Ödev Kontrol ve Yükleme Portalı (PHP)

Paylaşımlı hostingler (cPanel, Plesk, DirectAdmin vb.) için özel olarak geliştirilmiş; **MySQL veritabanı gerektirmeyen (JSON tabanlı)**, hafif, yüksek hızlı ve tam responsive (mobil uyumlu) açık kaynak ödev teslim ve yönetim sistemi.

---

## 🌟 Öne Çıkan Özellikler

### 🎓 Öğrenci Deneyimi
- **Gizlilik & KVKK Odaklı Doğrulama:** Öğrenci listeleri herkese açık değildir. Öğrenci sadece okul numarasını yazıp Enter'a basarak kendi kimliğini doğrular.
- **Otomatik Sınıf Algılama:** Numarası girilen öğrencinin sınıfı ve bilgileri sistem tarafından anında tespit edilir.
- **Pasif Sınıf Koruması:** Admin panelinden teslimata kapatılan (pasif) sınıfların öğrencileri "Öğrenci bulunamadı" uyarısıyla engellenir.
- **Dosya Olarak Yükleme:** Sürükle-bırak desteği ile PDF, Word (`.doc`, `.docx`), Excel (`.xls`, `.xlsx`), PowerPoint (`.ppt`, `.pptx`), Resim (`.jpg`, `.jpeg`, `.png`), Arşiv (`.zip`, `.rar`, `.7z`) ve Metin (`.txt`) formatları.
- **Metin Yapıştırma & Otomatik PDF:** Öğrencinin kopyalayıp yapıştırdığı ödev metinleri, okul başlıklı ve teslim bilgilerini içeren resmi bir **PDF belgesine** dönüştürülür.
- **Sınırsız Karakter Desteği:** İster tek cümle, ister sayfalarca uzun makale veya tez yapıştırılabilir.

### 👨‍🏫 Öğretmen / Admin Paneli (`/admin`)
- **Son Hareketler & İstatistikler:** Kimin ne zaman, hangi formatta ödev teslim ettiğini anlık takip eden canlı tablo.
- **Sınıf Yönetimi:** Yeni sınıf ekleme, sınıf adı düzenleme (klasörler ve öğrenciler otomatik güncellenir) ve tek tıkla aktif/pasif yapma.
- **Öğrenci Yönetimi:** Öğrenci ekleme, düzenleme, silme ve **e-Okul'dan kopyalanan listeyi tek tıkla toplu içe aktarma**.
- **Sınıf Klasörleri & Toplu ZIP İndirme:** Her sınıfın ödev klasörünü tek tıkla sıkıştırılmış ZIP arşivi olarak bilgisayara indirme.
- **Sistem Sıfırlama:** Dönem sonunda veya yeni eğitim yılında sistemi tek tıkla sıfırlama imkanı.

---

## 📂 Otomatik Dosya İsimlendirme Kuralı

Öğrenci ödevini ister dosya ister metin olarak yüklesin, sistem dosyayı otomatik olarak şu standartta arşivler:

```text
uploads/siniflar/<Sınıf Adı>/<ÖğrenciNo>-<ad>-<soyad>.<uzantı>
Örnek: uploads/siniflar/10-A/101-ahmet-yilmaz.docx
Örnek: uploads/siniflar/10-B/102-ayse-demir.pdf
```

---

## 🚀 Kurulum (Paylaşımlı Hosting / cPanel / Plesk)

1. Bu depodaki dosyaları indirin veya ZIP olarak paketleyin.
2. Hostinginizin `public_html` (veya dilediğiniz bir alt klasöre, örn: `public_html/odev`) dizinine yükleyip çıkartın.
3. `data/` ve `uploads/` klasörlerinin yazma izinlerinin (`chmod 755` veya `775`) açık olduğundan emin olun.
4. Tarayıcınızdan `/admin` adresine gidin. Karşınıza gelen **İlk Kurulum Sihirbazı** ile yönetici kullanıcı adınızı ve şifrenizi belirleyin.
5. Sınıflarınızı ve öğrencilerinizi (e-Okul'dan toplu aktarım ile saniyeler içinde) ekleyip kullanmaya başlayın!

---

## 🔒 Güvenlik Standartları

- **Şifreleme:** Yönetici şifresi veritabanında tek yönlü Bcrypt hash ile saklanır.
- **Veri Koruması:** `data/` klasörüne web üzerinden doğrudan erişim `.htaccess` ile engellenmiştir.
- **Yükleme Koruması:** `uploads/` klasöründe PHP script çalıştırma motoru kapatılmıştır.
- **Hafiflik:** Harici veritabanı sürücüsü gerektirmez, PHP 7.4+ ve PHP 8.x sürümleriyle tam uyumludur.

---

## 📄 Lisans
Bu proje [MIT Lisansı](LICENSE) kapsamında açık kaynak olarak sunulmuştur.
