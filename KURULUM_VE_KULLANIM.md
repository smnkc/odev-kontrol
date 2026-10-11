# 📚 Ödev Yükleme ve Teslim Portalı - Kurulum Kılavuzu

Paylaşımlı hostingler (cPanel, Plesk, DirectAdmin vb.) için özel olarak optimize edilmiş, veritabanı (MySQL) gerektirmeyen, yüksek hızlı ve güvenli PHP ödev teslim sistemi.

---

## 🚀 Paylaşımlı Hostinge Kurulum (3 Adım)

### 1. Dosyaları Hostinge Yükleyin
- Hosting kontrol panelinize (cPanel / Plesk) giriş yapın.
- **Dosya Yöneticisi (File Manager)** bölümünü açın.
- Sitenizin ana dizinine (`public_html`) veya dilediğiniz bir alt klasöre (örneğin `public_html/odev`) gidin.
- Size teslim edilen **`odev-yukleme-sistemi.zip`** dosyasını yükleyin ve **Çıkart (Extract)** butonuna basın.

### 2. Klasör İzinlerini (CHMOD) Kontrol Edin
Sistemin dosya kaydedebilmesi için aşağıdaki klasörlerin yazma iznine sahip olması gerekir:
- `data/` klasörü: **755** veya **775**
- `uploads/` klasörü ve altındaki `uploads/siniflar/` klasörü: **755** veya **775**

*(Çoğu cPanel/Plesk sunucusunda bu izinler zip çıkartıldığında otomatik olarak 755 gelir).*

### 3. Kullanmaya Başlayın!
- **Öğrenci Portalı:** `https://site-adresiniz.com/` (veya `/odev/`)
- **Öğretmen / Admin Paneli:** `https://site-adresiniz.com/admin/`

---

## 🛡️ Güvenlik ve Gizlilik Özellikleri

1. **Öğrenci Gizliliği (KVKK Uyumu):**
   - Öğrenciler diğer sınıf arkadaşlarının isim veya numaralarını göremez.
   - Sadece kendi okul numarasını yazıp Enter'a basarak kendi kimliğini doğrular ve ödev yükleme sayfasına geçer.
2. **Pasif Sınıf Koruması:**
   - Admin panelinden pasif yapılan sınıfların öğrencileri numara girseler dahi "Öğrenci bulunamadı" uyarısı alır ve ödev yükleyemezler.
3. **Veri ve Dosya Koruması (.htaccess):**
   - `data/` klasörüne web tarayıcısından doğrudan erişim engellenmiştir.
   - `uploads/` klasörü içine kötü niyetli PHP betikleri yüklenip çalıştırılamaz (Script çalıştırma motoru kapatılmıştır).
4. **Şifre Güvenliği:**
   - Öğretmen şifresi veritabanında Bcrypt algoritmasıyla tek yönlü hash'lenmiş olarak saklanır.

---

## 📁 Dosya İsimlendirme ve Arşivleme Kuralı

- **Format:** `ÖğrenciNo-ad-soyad.uzantı`
- **Örnek:** `101-ahmet-yilmaz.docx` veya `123-ahmet-yilmaz.pdf`
- **Konum:** `uploads/siniflar/<Sınıf Adı>/`
- **Desteklenen Uzantılar:** PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG, ZIP, RAR, 7Z, TXT.
- **Metin Olarak Yapıştırılan Ödevler:** Sistem tarafından otomatik olarak okul başlıklı, teslim tarihi ve öğrenci bilgileri içeren resmi **PDF** belgesine dönüştürülür.

---

## ⚙️ Öğretmen Paneli Yetenekleri (`/admin`)

- **Son Hareketler:** En son kimin ne zaman, hangi formatta ödev yüklediğini canlı izleme.
- **Sınıf Yönetimi:** Yeni sınıf ekleme, sınıf adı düzenleme (klasörler ve öğrenciler otomatik güncellenir), sınıfları tek tıkla aktif/pasif yapma.
- **Öğrenci Yönetimi:** Öğrenci ekleme, düzenleme, silme ve **e-Okul'dan kopyalanan listeyi tek tıkla toplu içe aktarma**.
- **Sınıf Klasörleri & İndir:** Her sınıfın ödevlerini tek tıkla toplu **ZIP** olarak bilgisayarınıza indirme.
- **Ayarlar:** Şifre ve kullanıcı adı değiştirme, dönem sonunda **Sistemi Sıfırlama**.
