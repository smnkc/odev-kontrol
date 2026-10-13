<?php
/**
 * Odev Sistemi - E-Posta Bildirim Modulu (PHPMailer)
 * Yeni bir odev yuklendiginde veya metin gonderildiginde ogretmene anlik bildirim gonderir.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

/**
 * Ortam degiskeni veya config degerini okur.
 */
function get_mail_config(string $key, $default = null)
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    return $default;
}

/**
 * E-Posta bildirim ayarlarinin aktif olup olmadigini kontrol eder.
 */
function is_mail_configured(): bool
{
    $enabled = get_mail_config('MAIL_ENABLED', 'true');
    if ($enabled === 'false' || $enabled === '0' || $enabled === false) {
        return false;
    }

    $host = get_mail_config('SMTP_HOST');
    $user = get_mail_config('SMTP_USERNAME');
    $pass = get_mail_config('SMTP_PASSWORD');
    $to = get_mail_config('MAIL_TO_ADDRESS');

    return !empty($host) && !empty($user) && !empty($pass) && !empty($to);
}

/**
 * Yeni bir odev yuklendiginde ogretmene e-posta bildirimi gonderir.
 *
 * @param array $submission [
 *    'sinif' => '...',
 *    'no' => '...',
 *    'ad_soyad' => '...',
 *    'dosya_adi' => '...',
 *    'dosya_boyutu_fmt' => '...',
 *    'tur' => 'dosya' | 'metin',
 *    'tarih_saat' => '...'
 * ]
 */
function notify_teacher_new_submission(array $submission): bool
{
    if (!is_mail_configured()) {
        return false;
    }

    $siteTag = get_mail_config('MAIL_SITE_TAG', 'Ödev Portalı');
    $siteUrl = rtrim((string)get_mail_config('SITE_URL', ''), '/');
    $adminUrl = !empty($siteUrl) ? $siteUrl . '/admin/' : 'admin/';

    $sinif = htmlspecialchars($submission['sinif'] ?? '-');
    $no = htmlspecialchars($submission['no'] ?? '-');
    $adSoyad = htmlspecialchars($submission['ad_soyad'] ?? 'Öğrenci');
    $dosyaAdi = htmlspecialchars($submission['dosya_adi'] ?? '-');
    $boyut = htmlspecialchars($submission['dosya_boyutu_fmt'] ?? '-');
    $turLabel = ($submission['tur'] ?? '') === 'metin' ? 'Metin (Otomatik PDF’e Dönüştürüldü)' : 'Dosya Yükleme';
    $tarihSaat = htmlspecialchars($submission['tarih_saat'] ?? date('d.m.Y H:i:s'));
    $ip = htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Bilinmiyor');

    $subject = "[{$siteTag}] 📄 Yeni Ödev: {$sinif} - {$adSoyad} (#{$no})";

    $htmlBody = '
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f1f5f9; margin: 0; padding: 20px; color: #1e293b; }
            .container { max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
            .header { background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: #ffffff; padding: 26px 24px; text-align: left; }
            .header-tag { display: inline-block; background: rgba(255, 255, 255, 0.2); color: #ffffff; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
            .header h1 { margin: 0; font-size: 21px; font-weight: 800; color: #ffffff; letter-spacing: -0.3px; }
            .content { padding: 24px; }
            .badge-class { display: inline-block; background: #e0e7ff; color: #4338ca; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 700; }
            .info-grid { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 20px; margin: 18px 0 24px 0; }
            .info-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; font-size: 13.5px; border-bottom: 1px dashed #e2e8f0; }
            .info-row:last-child { border-bottom: none; }
            .info-label { color: #64748b; font-weight: 600; }
            .info-val { color: #0f172a; font-weight: 700; text-align: right; }
            .file-name { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; background: #e2e8f0; color: #1e293b; padding: 3px 8px; border-radius: 6px; font-size: 12px; }
            .btn-action { display: block; text-align: center; background: #4f46e5; color: #ffffff !important; text-decoration: none; padding: 14px 24px; border-radius: 12px; font-size: 14px; font-weight: 700; letter-spacing: 0.3px; box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3); transition: background 0.2s; }
            .footer { padding: 16px 24px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: center; font-size: 11px; color: #94a3b8; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <span class="header-tag">' . htmlspecialchars($siteTag) . '</span>
                <h1>📥 Yeni Ödev Teslim Edildi</h1>
            </div>
            <div class="content">
                <p style="margin-top:0; font-size:14px; color:#475569; line-height: 1.5;">
                    Sisteminize yeni bir öğrenci ödevi başarıyla yüklendi:
                </p>

                <div class="info-grid">
                    <div class="info-row">
                        <span class="info-label">👤 Öğrenci:</span>
                        <span class="info-val">' . $adSoyad . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">🏫 Sınıfı:</span>
                        <span class="info-val"><span class="badge-class">' . $sinif . '</span></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">🔢 Okul No:</span>
                        <span class="info-val">#' . $no . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">📄 Dosya Adı:</span>
                        <span class="info-val"><span class="file-name">' . $dosyaAdi . '</span></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">💾 Dosya Boyutu:</span>
                        <span class="info-val">' . $boyut . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">📝 Teslim Türü:</span>
                        <span class="info-val">' . $turLabel . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">🕒 Teslim Zamanı:</span>
                        <span class="info-val">' . $tarihSaat . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">🌐 Gönderen IP:</span>
                        <span class="info-val" style="font-weight:600; color:#64748b; font-size:12px;">' . $ip . '</span>
                    </div>
                </div>

                <a href="' . htmlspecialchars($adminUrl) . '" class="btn-action" target="_blank">
                    👉 Yönetici Paneline Git & Ödevleri Gör &rarr;
                </a>
            </div>
            <div class="footer">
                Bu bildirim <strong>' . htmlspecialchars($siteTag) . '</strong> tarafından otomatik olarak gönderilmiştir.
            </div>
        </div>
    </body>
    </html>';

    $plainText = "Yeni Ödev Teslimi\n\n"
        . "Öğrenci: {$submission['ad_soyad']} (#{$submission['no']})\n"
        . "Sınıf: {$submission['sinif']}\n"
        . "Dosya: {$submission['dosya_adi']} ({$boyut})\n"
        . "Tür: {$turLabel}\n"
        . "Tarih: {$tarihSaat}\n"
        . "Admin Paneli: {$adminUrl}\n";

    return send_smtp_email($subject, $htmlBody, $plainText);
}

/**
 * PHPMailer ile SMTP uzerinden e-posta gonderimini gerceklestirir.
 */
function send_smtp_email(string $subject, string $htmlBody, string $altBody = ''): bool
{
    $mail = new PHPMailer(true);

    try {
        // Sunucu Ayarlari
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host = get_mail_config('SMTP_HOST', 'localhost');
        $mail->SMTPAuth = true;
        $mail->Username = get_mail_config('SMTP_USERNAME');
        $mail->Password = get_mail_config('SMTP_PASSWORD');

        $secure = strtolower((string)get_mail_config('SMTP_SECURE', 'ssl'));
        if ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = false;
            $mail->SMTPAutoTLS = false;
        }

        $mail->Port = (int)get_mail_config('SMTP_PORT', 465);

        // cPanel Exim SSL sertifika uyumlulugu
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Zaman asimi (Ogrencinin beklemesini engellemek icin maks 8 saniye)
        $mail->Timeout = 8;

        // Gonderici & Alici
        $fromEmail = get_mail_config('MAIL_FROM_ADDRESS', get_mail_config('SMTP_USERNAME'));
        $fromName = get_mail_config('MAIL_FROM_NAME', get_mail_config('MAIL_SITE_TAG', 'Ödev Portalı'));
        $mail->setFrom($fromEmail, $fromName);

        $toEmail = get_mail_config('MAIL_TO_ADDRESS');
        $mail->addAddress($toEmail);

        // Icerik
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = !empty($altBody) ? strip_tags($altBody) : strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Ogrencinin yukleme surecini bozmamak icin hata loglanir
        error_log("Odev Portali E-Posta Gonderim Hatasi: " . $mail->ErrorInfo);
        return false;
    }
}
