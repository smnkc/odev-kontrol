<?php
/**
 * Odev Sistemi - Kimlik Dogrulama ve Guvenlik Yoneticisi
 */

require_once __DIR__ . '/db.php';

function init_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        // Guvenli session parametreleri
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_start();
    }
}

init_session();

/**
 * CSRF Token Uret
 */
function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token Dogrula
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Ilk kurulum gerekiyor mu?
 */
function is_initial_setup_required(): bool
{
    $config = JsonDB::getConfig();
    $envPass = getenv('ADMIN_PASSWORD');
    
    // Hem config icinde hash bos hem de .env icinde sifre tanimli degilse kurulum gerekir
    return empty($config['admin_password_hash']) && empty($envPass);
}

/**
 * Ilk kurulumu tamamla
 */
function setup_admin_account(string $username, string $password): bool
{
    $username = trim($username);
    if (strlen($username) < 3 || strlen($password) < 6) {
        return false;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    return JsonDB::saveConfig([
        'admin_username' => $username,
        'admin_password_hash' => $hash
    ]);
}

/**
 * Admin giris kontrolu
 */
function verify_admin_login(string $username, string $password): bool
{
    $config = JsonDB::getConfig();
    $envUser = getenv('ADMIN_USERNAME');
    $envPass = getenv('ADMIN_PASSWORD');

    $storedUsername = !empty($envUser) ? $envUser : ($config['admin_username'] ?? 'admin');

    if ($username !== $storedUsername) {
        return false;
    }

    // Oncelikle config.json icindeki bcrypt hash'i kontrol et
    if (!empty($config['admin_password_hash'])) {
        return password_verify($password, $config['admin_password_hash']);
    }

    // Eger .env icinde duz sifre tanimlanmissa (fallback)
    if (!empty($envPass) && $password === $envPass) {
        return true;
    }

    return false;
}

/**
 * Admin oturumu ac
 */
function login_admin(string $username): void
{
    session_regenerate_id(true);
    $_SESSION['admin_logged'] = true;
    $_SESSION['admin_user'] = $username;
    $_SESSION['login_time'] = time();
}

/**
 * Admin oturumunu kapat
 */
function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Oturum acik mi?
 */
function is_admin_logged(): bool
{
    return !empty($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;
}

/**
 * Admin yetkisi zorunlu kil
 */
function require_admin_auth(): void
{
    if (!is_admin_logged()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Admin kullanici adi ve sifresini degistir
 */
function update_admin_profile(string $currentPassword, string $newUsername, string $newPassword): array
{
    $config = JsonDB::getConfig();
    $currentUsername = $config['admin_username'] ?? 'admin';

    // Mevcut sifreyi dogrula
    if (!verify_admin_login($currentUsername, $currentPassword)) {
        return ['success' => false, 'message' => 'Mevcut şifreniz hatalı.'];
    }

    $newUsername = trim($newUsername);
    if (strlen($newUsername) < 3) {
        return ['success' => false, 'message' => 'Kullanıcı adı en az 3 karakter olmalıdır.'];
    }

    if (!empty($newPassword) && strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'Yeni şifre en az 6 karakter olmalıdır.'];
    }

    $update = ['admin_username' => $newUsername];
    if (!empty($newPassword)) {
        $update['admin_password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT);
    }

    if (JsonDB::saveConfig($update)) {
        $_SESSION['admin_user'] = $newUsername;
        return ['success' => true, 'message' => 'Bilgiler başarıyla güncellendi.'];
    }

    return ['success' => false, 'message' => 'Ayarlar kaydedilemedi.'];
}
