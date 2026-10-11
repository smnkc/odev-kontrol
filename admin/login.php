<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';

if (is_admin_logged()) {
    header('Location: index.php');
    exit;
}

$isSetup = is_initial_setup_required();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isSetup) {
        // Ilk Kurulum Islemi
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (strlen($username) < 3) {
            $error = 'Kullanıcı adı en az 3 karakter olmalıdır.';
        } elseif (strlen($password) < 6) {
            $error = 'Şifre en az 6 karakter olmalıdır.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'Girdiğiniz şifreler eşleşmiyor.';
        } else {
            if (setup_admin_account($username, $password)) {
                login_admin($username);
                header('Location: index.php?setup=success');
                exit;
            } else {
                $error = 'Hesap oluşturulurken bir hata oluştu.';
            }
        }
    } else {
        // Normal Giris Islemi
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Lütfen kullanıcı adı ve şifrenizi giriniz.';
        } else {
            if (verify_admin_login($username, $password)) {
                login_admin($username);
                header('Location: index.php');
                exit;
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }
}

$config = JsonDB::getConfig();
?>
<!DOCTYPE html>
<html lang="tr" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= $isSetup ? 'İlk Kurulum' : 'Öğretmen Girişi' ?> - <?= htmlspecialchars($config['app_name']) ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="flex flex-col min-h-full items-center justify-center p-4 sm:p-6 text-slate-800 antialiased selection:bg-brand-500 selection:text-white">
    <div class="max-w-md w-full">
        <!-- Logo & Baslik -->
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-white shadow-xl shadow-brand-500/30 mx-auto mb-4">
                <i data-lucide="shield-lock" class="w-7 h-7"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">
                <?= $isSetup ? 'Yönetici Kurulumu' : 'Öğretmen Girişi' ?>
            </h1>
            <p class="mt-1.5 text-xs text-slate-400">
                <?= $isSetup ? 'Sistemi kullanmaya başlamak için şifrenizi belirleyin.' : htmlspecialchars($config['okul_adi']) ?>
            </p>
        </div>

        <!-- Giris / Kurulum Karti -->
        <div class="bg-white rounded-3xl shadow-2xl p-6 sm:p-8 border border-slate-800">
            <?php if (!empty($error)): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center space-x-2.5">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($isSetup): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start space-x-2.5">
                    <i data-lucide="key" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <p class="font-bold">İlk Kurulum Sihirbazı</p>
                        <p class="text-[11px] text-amber-800 mt-0.5">Sistemde henüz yönetici şifresi bulunmuyor. Lütfen güvenli bir kullanıcı adı ve şifre belirleyiniz.</p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-4">
                <!-- Kullanici Adi -->
                <div>
                    <label for="username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kullanıcı Adı
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="user" class="w-4 h-4"></i>
                        </div>
                        <input type="text" id="username" name="username" required autocomplete="username"
                            value="<?= htmlspecialchars($_POST['username'] ?? ($isSetup ? 'admin' : '')) ?>"
                            placeholder="admin veya adınız"
                            class="w-full pl-10 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <!-- Sifre -->
                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        <?= $isSetup ? 'Yeni Şifreniz' : 'Şifre' ?>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </div>
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-10 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <?php if ($isSetup): ?>
                    <!-- Sifre Tekrar (Kurulum modunda) -->
                    <div>
                        <label for="password_confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Şifre Tekrarı
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="check-check" class="w-4 h-4"></i>
                            </div>
                            <input type="password" id="password_confirm" name="password_confirm" required
                                placeholder="••••••••"
                                class="w-full pl-10 pr-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3.5 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm flex items-center justify-center space-x-2 shadow-lg shadow-brand-500/25 active:scale-[0.98] transition-all">
                        <i data-lucide="<?= $isSetup ? 'check-circle' : 'log-in' ?>" class="w-4 h-4"></i>
                        <span><?= $isSetup ? 'Hesabı Oluştur ve Giriş Yap' : 'Giriş Yap' ?></span>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-4 border-t border-slate-100 text-center">
                <a href="../index.php" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-slate-500 hover:text-brand-600 transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Öğrenci Portalı Ana Sayfasına Dön</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
