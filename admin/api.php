<?php
/**
 * Odev Sistemi - Admin API Servisi
 * Ogrenci yonetimi, hareket listesi, dosya silme, sinif ZIP indirme, sistem sifirlama ve profil guncelleme.
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

// Oturum kontrolu
if (!is_admin_logged()) {
    json_response(['success' => false, 'message' => 'Yetkisiz erişim. Lütfen giriş yapınız.'], 401);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. Ogrenci Ekle / Guncelle
if ($action === 'save_student') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $no = trim($_POST['no'] ?? '');
    $ad = trim($_POST['ad'] ?? '');
    $soyad = trim($_POST['soyad'] ?? '');
    $sinif = trim($_POST['sinif'] ?? '');
    $program = trim($_POST['program'] ?? '');
    $aktif = isset($_POST['aktif']) ? (bool)$_POST['aktif'] : true;

    if (empty($no) || empty($ad) || empty($soyad) || empty($sinif)) {
        json_response(['success' => false, 'message' => 'Numara, ad, soyad ve sınıf alanları zorunludur.'], 400);
    }

    $saved = JsonDB::saveStudent([
        'no' => $no,
        'ad' => $ad,
        'soyad' => $soyad,
        'sinif' => $sinif,
        'program' => $program,
        'aktif' => $aktif
    ]);

    if ($saved) {
        // Sinif klasorunun varligindan emin ol
        $folder = CLASSES_UPLOAD_DIR . '/' . sanitize_folder_name($sinif);
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        json_response(['success' => true, 'message' => 'Öğrenci bilgileri başarıyla kaydedildi.']);
    } else {
        json_response(['success' => false, 'message' => 'Öğrenci kaydedilemedi.'], 500);
    }
}

// 2. Ogrenci Sil
if ($action === 'delete_student') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $sinif = trim($_POST['sinif'] ?? '');
    $no = trim($_POST['no'] ?? '');

    if (empty($sinif) || empty($no)) {
        json_response(['success' => false, 'message' => 'Öğrenci sınıfı veya numarası eksik.'], 400);
    }

    if (JsonDB::deleteStudent($sinif, $no)) {
        json_response(['success' => true, 'message' => 'Öğrenci başarıyla silindi.']);
    } else {
        json_response(['success' => false, 'message' => 'Öğrenci silinemedi.'], 500);
    }
}

// 3. Toplu Ogrenci Ekleme (Metin veya CSV)
if ($action === 'bulk_import') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $bulkText = trim($_POST['bulk_text'] ?? '');
    $defaultSinif = trim($_POST['default_sinif'] ?? '');

    if (empty($bulkText)) {
        json_response(['success' => false, 'message' => 'Lütfen öğrenci listesini giriniz.'], 400);
    }

    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $bulkText));
    $addedCount = 0;

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;

        // Ayirici bul: Sekme (tab), Virgul, Noktali Virgul veya Tire
        $parts = [];
        if (strpos($line, "\t") !== false) {
            $parts = explode("\t", $line);
        } elseif (strpos($line, ",") !== false) {
            $parts = explode(",", $line);
        } elseif (strpos($line, ";") !== false) {
            $parts = explode(";", $line);
        } else {
            // Boslukla ayirma: No [Ad Soyad]
            $spaceParts = preg_split('/\s+/', $line, 2);
            if (count($spaceParts) === 2 && is_numeric($spaceParts[0])) {
                $parts = [$spaceParts[0], $spaceParts[1]];
            }
        }

        if (count($parts) >= 2) {
            $no = trim($parts[0]);
            $nameStr = trim($parts[1]);
            $sinif = isset($parts[2]) && !empty(trim($parts[2])) ? trim($parts[2]) : $defaultSinif;

            if (empty($sinif)) {
                $sinif = '10-A';
            }

            // Ad ve soyadi ayir
            $nameParts = preg_split('/\s+/', $nameStr);
            if (count($nameParts) > 1) {
                $soyad = array_pop($nameParts);
                $ad = implode(' ', $nameParts);
            } else {
                $ad = $nameStr;
                $soyad = '';
            }

            if (!empty($no) && !empty($ad)) {
                JsonDB::saveStudent([
                    'no' => $no,
                    'ad' => $ad,
                    'soyad' => $soyad,
                    'sinif' => $sinif,
                    'aktif' => true
                ]);
                $addedCount++;
            }
        }
    }

    json_response([
        'success' => true,
        'message' => "Toplam {$addedCount} öğrenci başarıyla içe aktarıldı/güncellendi."
    ]);
}

// 4. Tek Yukleme Kaydini ve Dosyasini Sil
if ($action === 'delete_upload') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $uploadId = trim($_POST['upload_id'] ?? '');
    if (empty($uploadId)) {
        json_response(['success' => false, 'message' => 'Kayıt ID eksik.'], 400);
    }

    if (JsonDB::deleteUpload($uploadId)) {
        json_response(['success' => true, 'message' => 'Ödev kaydı ve dosyası silindi.']);
    } else {
        json_response(['success' => false, 'message' => 'Kayıt silinemedi.'], 500);
    }
}

// 5. Sistemi Sifirla (Tum Odevleri ve Loglari Temizle)
if ($action === 'reset_system') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $adminPassword = $_POST['admin_password'] ?? '';
    $currentUser = $_SESSION['admin_user'] ?? 'admin';

    // Guvenlik: Admin sifresini dogrula
    if (!verify_admin_login($currentUser, $adminPassword)) {
        json_response(['success' => false, 'message' => 'Sistem sıfırlama işlemi için girdiğiniz yönetici şifresi hatalı.'], 403);
    }

    $res = JsonDB::resetAllUploads();
    json_response([
        'success' => true,
        'message' => "Sistem başarıyla sıfırlandı. Toplam {$res['deleted_files']} ödev dosyası ve hareket kayıtları temizlendi."
    ]);
}

// 6. Sinif Klasorunu ZIP Olarak Indir
if ($action === 'download_class_zip') {
    $sinif = trim($_GET['sinif'] ?? '');
    if (empty($sinif)) {
        die('Sınıf belirtilmedi.');
    }

    $folderName = sanitize_folder_name($sinif);
    $classDir = CLASSES_UPLOAD_DIR . '/' . $folderName;

    if (!is_dir($classDir)) {
        die('Bu sınıf için yükleme klasörü bulunamadı.');
    }

    // Gecici ZIP olustur
    $zipFilename = 'odevler-' . turkish_slug($sinif) . '-' . date('Ymd_His') . '.zip';
    $zipPath = sys_get_temp_dir() . '/' . $zipFilename;

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        die('ZIP arşivi oluşturulamadı.');
    }

    $files = scandir($classDir);
    $fileCount = 0;

    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || $file === '.gitkeep') continue;
        $fullPath = $classDir . '/' . $file;
        if (is_file($fullPath)) {
            $zip->addFile($fullPath, $file);
            $fileCount++;
        }
    }

    $zip->close();

    if ($fileCount === 0) {
        @unlink($zipPath);
        die("<script>alert('Bu sınıfa ait henüz yüklenmiş ödev dosyası bulunmuyor.'); window.history.back();</script>");
    }

    // ZIP dosyasini indir
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Pragma: no-cache');
    header('Expires: 0');
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

// 7. Yonetici Profil / Sifre Degistir
if ($action === 'update_profile') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newUsername = trim($_POST['new_username'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $newPasswordConfirm = $_POST['new_password_confirm'] ?? '';

    if (!empty($newPassword) && $newPassword !== $newPasswordConfirm) {
        json_response(['success' => false, 'message' => 'Yeni şifreler birbiriyle uyuşmuyor.'], 400);
    }

    $res = update_admin_profile($currentPassword, $newUsername, $newPassword);
    if ($res['success']) {
        json_response(['success' => true, 'message' => $res['message']]);
    } else {
        json_response(['success' => false, 'message' => $res['message']], 400);
    }
}

// 8. Sinif Ekle / Duzenle
if ($action === 'save_class') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $ad = trim($_POST['ad'] ?? '');
    $program = trim($_POST['program'] ?? '');
    $oldAd = trim($_POST['old_ad'] ?? '');
    $aktif = isset($_POST['aktif']) ? (bool)$_POST['aktif'] : true;

    if (empty($ad)) {
        json_response(['success' => false, 'message' => 'Sınıf adı boş bırakılamaz.'], 400);
    }

    if (JsonDB::saveClass(['ad' => $ad, 'program' => $program, 'aktif' => $aktif], $oldAd)) {
        $msg = !empty($oldAd) && $oldAd !== $ad 
            ? "Sınıf adı '{$ad}' olarak güncellendi ve ilgili öğrenciler/klasör taşındı." 
            : "Sınıf bilgileri kaydedildi.";
        json_response(['success' => true, 'message' => $msg]);
    } else {
        json_response(['success' => false, 'message' => 'Sınıf kaydedilemedi.'], 500);
    }
}

// 9. Sinif Sil
if ($action === 'delete_class') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $ad = trim($_POST['ad'] ?? '');
    if (empty($ad)) {
        json_response(['success' => false, 'message' => 'Sınıf adı belirtilmedi.'], 400);
    }

    if (JsonDB::deleteClass($ad)) {
        json_response(['success' => true, 'message' => "'{$ad}' sınıfı başarıyla silindi."]);
    } else {
        json_response(['success' => false, 'message' => 'Sınıf silinemedi.'], 500);
    }
}

// 10. Sinif Aktif/Pasif Durumunu Degistir
if ($action === 'toggle_class_active') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $ad = trim($_POST['ad'] ?? '');
    $aktif = isset($_POST['aktif']) && ($_POST['aktif'] === 'true' || $_POST['aktif'] === '1' || $_POST['aktif'] === true);

    if (empty($ad)) {
        json_response(['success' => false, 'message' => 'Sınıf adı belirtilmedi.'], 400);
    }

    if (JsonDB::toggleClassActive($ad, $aktif)) {
        $statusText = $aktif ? 'aktif edildi (öğrenciler ödev yükleyebilir)' : 'pasif yapıldı (öğrenci ekranında gizlendi)';
        json_response(['success' => true, 'message' => "'{$ad}' sınıfı {$statusText}."]);
    } else {
        json_response(['success' => false, 'message' => 'Durum güncellenemedi.'], 500);
    }
}
// 11. Test E-Postasi Gonder
if ($action === 'test_mail') {
    require_once dirname(__DIR__) . '/includes/mailer.php';
    if (!is_mail_configured()) {
        json_response(['success' => false, 'message' => 'E-posta bildirim ayarları yapılandırılmamış veya eksik.'], 400);
    }

    $to = get_mail_config('MAIL_TO_ADDRESS');
    $res = notify_teacher_new_submission([
        'sinif' => '10-A',
        'no' => '101',
        'ad_soyad' => 'Örnek Öğrenci (Test Bildirimi)',
        'dosya_adi' => '101-ornek-odev.pdf',
        'dosya_boyutu_fmt' => '120 KB',
        'tur' => 'dosya',
        'tarih_saat' => date('d.m.Y H:i:s')
    ]);

    if ($res) {
        json_response(['success' => true, 'message' => "Test e-postası başarıyla {$to} adresine gönderildi."]);
    } else {
        json_response(['success' => false, 'message' => 'E-posta gönderilemedi. Lütfen sunucu ve SMTP ayarlarınızı kontrol edin.'], 500);
    }
}

json_response(['success' => false, 'message' => 'Bilinmeyen işlem.'], 404);
