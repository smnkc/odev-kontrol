<?php
if (!defined('APP_ROOT')) {
    require_once dirname(__DIR__) . '/includes/config.php';
}
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin_auth();

$currentPage = basename($_SERVER['PHP_SELF']);
$config = JsonDB::getConfig();
$adminUser = $_SESSION['admin_user'] ?? 'Öğretmen';
?>
<!DOCTYPE html>
<html lang="tr" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle ?? 'Öğretmen Yönetim Paneli') ?></title>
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
    <!-- Ozel Stiller -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="flex flex-col min-h-full text-slate-800 antialiased selection:bg-brand-500 selection:text-white">
    <!-- Admin Ust Navigasyon Bar -->
    <header class="sticky top-0 z-30 bg-slate-900 border-b border-slate-800 text-white shadow-md">
        <!-- 1. Satir: Logo ve Profil / Cikis -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-14">
                <!-- Sol: Logo ve Panel Basligi -->
                <a href="index.php" class="flex items-center space-x-2.5 truncate mr-3 group">
                    <div class="w-8 h-8 rounded-xl bg-brand-600 flex items-center justify-center text-white shadow-md shadow-brand-500/30 flex-shrink-0 group-hover:scale-105 transition-transform">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </div>
                    <div class="truncate">
                        <span class="block text-sm font-bold tracking-tight leading-tight truncate">Öğretmen Paneli</span>
                        <span class="block text-[11px] text-slate-400 truncate"><?= htmlspecialchars($config['okul_adi']) ?></span>
                    </div>
                </a>

                <!-- Sag: Kullanici Profili, Siteye Don & Cikis -->
                <div class="flex items-center space-x-2 sm:space-x-3 flex-shrink-0">
                    <a href="../index.php" target="_blank" class="inline-flex items-center space-x-1 text-xs font-semibold text-slate-300 hover:text-white px-2.5 py-1.5 rounded-lg hover:bg-slate-800 transition-colors">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Siteye Git</span>
                    </a>
                    <div class="flex items-center space-x-1.5 pl-2 border-l border-slate-800">
                        <div class="w-6 h-6 rounded-full bg-brand-700/60 border border-brand-500/40 flex items-center justify-center text-[11px] font-bold text-white">
                            <?= strtoupper(mb_substr($adminUser, 0, 1)) ?>
                        </div>
                        <span class="text-xs font-bold text-slate-300 hidden md:inline"><?= htmlspecialchars($adminUser) ?></span>
                    </div>
                    <a href="logout.php" class="inline-flex items-center space-x-1 text-xs font-bold text-rose-300 hover:text-rose-100 bg-rose-500/10 hover:bg-rose-500/20 px-2.5 py-1.5 rounded-lg border border-rose-500/20 transition-all">
                        <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Çıkış</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 2. Satir: Yatay Sekme Menusu (Tum ekran boyutlarinda kesintisiz, akici, asla sikismayan) -->
        <div class="border-t border-slate-800/80 bg-slate-900/90 backdrop-blur-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="flex items-center space-x-1 overflow-x-auto no-scrollbar py-1.5 -mx-1 px-1">
                    <a href="index.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1.5 whitespace-nowrap transition-all flex-shrink-0 <?= $currentPage === 'index.php' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' ?>">
                        <i data-lucide="activity" class="w-3.5 h-3.5 text-brand-400"></i>
                        <span>Son Hareketler</span>
                    </a>
                    <a href="siniflar.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1.5 whitespace-nowrap transition-all flex-shrink-0 <?= $currentPage === 'siniflar.php' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' ?>">
                        <i data-lucide="graduation-cap" class="w-3.5 h-3.5 text-brand-400"></i>
                        <span>Sınıflar</span>
                    </a>
                    <a href="ogrenciler.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1.5 whitespace-nowrap transition-all flex-shrink-0 <?= $currentPage === 'ogrenciler.php' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' ?>">
                        <i data-lucide="users" class="w-3.5 h-3.5 text-brand-400"></i>
                        <span>Öğrenciler</span>
                    </a>
                    <a href="dosyalar.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1.5 whitespace-nowrap transition-all flex-shrink-0 <?= $currentPage === 'dosyalar.php' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' ?>">
                        <i data-lucide="folder-archive" class="w-3.5 h-3.5 text-brand-400"></i>
                        <span>Sınıf Klasörleri & İndir</span>
                    </a>
                    <a href="ayarlar.php" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center space-x-1.5 whitespace-nowrap transition-all flex-shrink-0 <?= $currentPage === 'ayarlar.php' ? 'bg-slate-800 text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' ?>">
                        <i data-lucide="settings" class="w-3.5 h-3.5 text-brand-400"></i>
                        <span>Ayarlar & Sıfırlama</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Bildirim Toast Kapsayicisi -->
    <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col space-y-2 pointer-events-none"></div>

    <!-- Admin Ana Icerik -->
    <main class="flex-1 py-6 sm:py-8">
