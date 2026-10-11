<?php
/**
 * Odev Yukleme Sistemi - Genel Yapilandirma
 */

// Zaman dilimi ve karakter seti
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

// Temel Dizinler
define('APP_ROOT', dirname(__DIR__));
define('DATA_DIR', APP_ROOT . '/data');
define('UPLOADS_DIR', APP_ROOT . '/uploads');
define('CLASSES_UPLOAD_DIR', UPLOADS_DIR . '/siniflar');

// .env dosyasini yukle (varsa)
function load_env($filePath) {
    if (!file_exists($filePath)) return;
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            $val = trim($val, "\"'");
            if (!isset($_SERVER[$key]) && !isset($_ENV[$key])) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
}
load_env(APP_ROOT . '/.env');

// Hata Ayiklama
$appDebug = getenv('APP_DEBUG') === 'true';
if ($appDebug) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

/**
 * Turkce karakterleri koruyarak URL ve dosya adi dostu slug olusturur.
 * Ornek: "123", "Ahmet Yılmaz" -> "123-ahmet-yilmaz"
 */
function turkish_slug(string $text): string
{
    $search = ['Ç', 'ç', 'Ğ', 'ğ', 'ı', 'I', 'İ', 'i', 'Ö', 'ö', 'Ş', 'ş', 'Ü', 'ü'];
    $replace = ['c', 'c', 'g', 'g', 'i', 'i', 'i', 'i', 'o', 'o', 's', 's', 'u', 'u'];
    $text = str_replace($search, $replace, $text);
    $text = strtolower($text);
    // Harf ve rakam disindakileri tire yap
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text;
}

/**
 * Guvenli dosya adi uretir
 */
function generate_submission_filename(string $studentNo, string $studentName, string $extension): string
{
    $cleanNo = preg_replace('/[^0-9]/', '', $studentNo);
    if (empty($cleanNo)) {
        $cleanNo = '0';
    }
    $slugName = turkish_slug($studentName);
    $ext = strtolower(ltrim($extension, '.'));
    
    // Tehlikeli uzantilari engelle
    $dangerousExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'cgi', 'pl', 'py', 'sh', 'exe', 'bat', 'cmd', 'js', 'html', 'htm'];
    if (in_array($ext, $dangerousExts)) {
        $ext = 'txt';
    }

    return "{$cleanNo}-{$slugName}.{$ext}";
}

/**
 * Guvenli sinif klasor adi
 */
function sanitize_folder_name(string $className): string
{
    // Yalnizca harf, rakam, bosluk, tire ve parantezlere izin ver
    $clean = preg_replace('/[^\p{L}\p{N}\s\-\(\)\.]/u', '', $className);
    $clean = trim($clean);
    return !empty($clean) ? $clean : 'Genel';
}

/**
 * Dosya boyutunu okunabilir formata cevirir (KB, MB, GB)
 */
function format_bytes(int $bytes, int $precision = 1): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * JSON yanit dondurur ve programi guvenle sonlandirir
 */
function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
