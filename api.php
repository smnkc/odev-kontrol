<?php
/**
 * Odev Sistemi - Genel API Servisi
 * Sinif ogrencilerini getirme, dosya yukleme ve metin odev donusturme uclari.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/pdf_helper.php';
require_once __DIR__ . '/includes/mailer.php';

header('Content-Type: application/json; charset=UTF-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. Ogrenci Dogrula (Gizlilik: Liste donmez, yalnizca girilen numara aktif siniftaysa ogrenciyi onaylar)
if ($action === 'verify_student') {
    $no = trim($_POST['no'] ?? $_GET['no'] ?? '');
    $sinif = trim($_POST['sinif'] ?? $_GET['sinif'] ?? '');

    if (empty($no)) {
        json_response(['success' => false, 'message' => 'Lütfen okul numaranızı giriniz.'], 400);
    }

    // Ogrenciyi ve sinifinin aktifligini dogrula (Pasif sinifsa KESINLIKLE ogrenci bulunamaz doner)
    $student = JsonDB::findActiveStudent($no, !empty($sinif) ? $sinif : null);

    if (!$student) {
        json_response(['success' => false, 'message' => 'Öğrenci bulunamadı.'], 404);
    }

    json_response([
        'success' => true,
        'message' => 'Öğrenci doğrulandı.',
        'student' => [
            'no' => $student['no'],
            'ad_soyad' => $student['ad_soyad'],
            'sinif' => $student['sinif'],
            'program' => $student['program'] ?? ''
        ]
    ]);
}

// 2. Dosya Olarak Odev Yukle
if ($action === 'upload_file') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $sinif = trim($_POST['sinif'] ?? '');
    $no = trim($_POST['no'] ?? '');

    if (empty($sinif) || empty($no)) {
        json_response(['success' => false, 'message' => 'Öğrenci sınıfı veya numarası eksik.'], 400);
    }

    // Ogrenciyi veritabaninda dogrula (Sinifin aktif olmasi zorunludur)
    $student = JsonDB::getStudent($sinif, $no, true);
    if (!$student) {
        json_response(['success' => false, 'message' => 'Öğrenci bulunamadı.'], 404);
    }

    if (!isset($_FILES['homework_file']) || $_FILES['homework_file']['error'] !== UPLOAD_ERR_OK) {
        $errorCode = $_FILES['homework_file']['error'] ?? 'Bilinmiyor';
        $msg = 'Dosya yüklenemedi.';
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            $msg = 'Yüklenen dosya boyutu izin verilen sınırı aşıyor.';
        }
        json_response(['success' => false, 'message' => $msg, 'error_code' => $errorCode], 400);
    }

    $file = $_FILES['homework_file'];
    $fileSize = $file['size'];
    $originalName = $file['name'];

    // Yapilandirma kontrolleri
    $config = JsonDB::getConfig();
    $maxBytes = ($config['max_file_size_mb'] ?? 50) * 1024 * 1024;

    if ($fileSize > $maxBytes) {
        json_response([
            'success' => false,
            'message' => 'Dosya boyutu ' . ($config['max_file_size_mb'] ?? 50) . ' MB sınırından büyük olamaz.'
        ], 400);
    }

    $pathInfo = pathinfo($originalName);
    $ext = strtolower($pathInfo['extension'] ?? '');

    $allowedExts = $config['allowed_extensions'] ?? ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', '7z', 'jpg', 'jpeg', 'png', 'txt'];
    if (!in_array($ext, $allowedExts)) {
        json_response([
            'success' => false,
            'message' => "Bu dosya formatına izin verilmiyor (.{$ext}). İzin verilen formatlar: " . implode(', ', $allowedExts)
        ], 400);
    }

    // Isimlendirme Kurali: 123-ahmet-yilmaz.docx
    $targetFilename = generate_submission_filename($student['no'], $student['ad_soyad'], $ext);

    // Sinif klasoru: uploads/siniflar/10-A (Fen)/
    $folderName = sanitize_folder_name($student['sinif']);
    $targetDir = CLASSES_UPLOAD_DIR . '/' . $folderName;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $destination = $targetDir . '/' . $targetFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        json_response(['success' => false, 'message' => 'Dosya sunucuya kaydedilirken bir hata oluştu.'], 500);
    }

    // Yuklemeyi logla
    $relativePath = 'uploads/siniflar/' . $folderName . '/' . $targetFilename;
    $logData = [
        'sinif' => $student['sinif'],
        'no' => $student['no'],
        'ad_soyad' => $student['ad_soyad'],
        'dosya_adi' => $targetFilename,
        'dosya_yolu' => $relativePath,
        'dosya_boyutu' => $fileSize,
        'dosya_boyutu_fmt' => format_bytes($fileSize),
        'tur' => 'dosya',
        'tarih_saat' => date('d.m.Y H:i:s')
    ];
    JsonDB::logUpload($logData);

    // E-Posta bildirimi gonder
    notify_teacher_new_submission($logData);

    json_response([
        'success' => true,
        'message' => 'Ödeviniz başarıyla yüklendi!',
        'details' => [
            'ogrenci' => $student['ad_soyad'],
            'no' => $student['no'],
            'sinif' => $student['sinif'],
            'dosya_adi' => $targetFilename,
            'boyut' => format_bytes($fileSize),
            'tarih' => date('d.m.Y H:i:s'),
            'tur' => 'Dosya Yükleme'
        ]
    ]);
}

// 3. Metin Olarak Odev Yapistir -> PDF'e Donustur
if ($action === 'submit_text') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Geçersiz istek türü.'], 405);
    }

    $sinif = trim($_POST['sinif'] ?? '');
    $no = trim($_POST['no'] ?? '');
    $content = trim($_POST['text_content'] ?? '');

    if (empty($sinif) || empty($no)) {
        json_response(['success' => false, 'message' => 'Öğrenci sınıfı veya numarası eksik.'], 400);
    }

    if (empty($content) || mb_strlen(trim($content)) === 0) {
        json_response(['success' => false, 'message' => 'Lütfen ödev metninizi giriniz.'], 400);
    }

    // Ogrenciyi veritabaninda dogrula (Sinifin aktif olmasi zorunludur)
    $student = JsonDB::getStudent($sinif, $no, true);
    if (!$student) {
        json_response(['success' => false, 'message' => 'Öğrenci bulunamadı.'], 404);
    }

    $config = JsonDB::getConfig();

    // Isimlendirme Kurali: 123-ahmet-yilmaz.pdf
    $targetFilename = generate_submission_filename($student['no'], $student['ad_soyad'], 'pdf');

    // Sinif klasoru: uploads/siniflar/10-A (Fen)/
    $folderName = sanitize_folder_name($student['sinif']);
    $targetDir = CLASSES_UPLOAD_DIR . '/' . $folderName;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $destination = $targetDir . '/' . $targetFilename;

    // PDF Olustur
    $schoolName = $config['okul_adi'] ?? 'Ödev Teslim Portalı';
    $pdfCreated = create_homework_pdf($student, $content, $destination, $schoolName);

    if (!$pdfCreated || !file_exists($destination)) {
        json_response(['success' => false, 'message' => 'Metin PDF formatına dönüştürülürken bir hata oluştu.'], 500);
    }

    $fileSize = filesize($destination);
    $relativePath = 'uploads/siniflar/' . $folderName . '/' . $targetFilename;

    // Yuklemeyi logla
    $logData = [
        'sinif' => $student['sinif'],
        'no' => $student['no'],
        'ad_soyad' => $student['ad_soyad'],
        'dosya_adi' => $targetFilename,
        'dosya_yolu' => $relativePath,
        'dosya_boyutu' => $fileSize,
        'dosya_boyutu_fmt' => format_bytes($fileSize),
        'tur' => 'metin',
        'tarih_saat' => date('d.m.Y H:i:s')
    ];
    JsonDB::logUpload($logData);

    // E-Posta bildirimi gonder
    notify_teacher_new_submission($logData);

    json_response([
        'success' => true,
        'message' => 'Ödeviniz metin olarak alındı ve PDF belgesine dönüştürülerek yüklendi!',
        'details' => [
            'ogrenci' => $student['ad_soyad'],
            'no' => $student['no'],
            'sinif' => $student['sinif'],
            'dosya_adi' => $targetFilename,
            'boyut' => format_bytes($fileSize),
            'tarih' => date('d.m.Y H:i:s'),
            'tur' => 'Metin (PDF’e Dönüştürüldü)'
        ]
    ]);
}

json_response(['success' => false, 'message' => 'Bilinmeyen işlem.'], 404);
