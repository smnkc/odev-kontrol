<?php
if (!defined('APP_ROOT')) {
    require_once __DIR__ . '/config.php';
}
$config = JsonDB::getConfig();
$pageTitle = $pageTitle ?? $config['app_name'];
?>
<!DOCTYPE html>
<html lang="tr" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($pageTitle) ?></title>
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="flex flex-col min-h-full text-slate-800 antialiased selection:bg-brand-500 selection:text-white">
    <!-- Ust Navigasyon Bar -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo & Baslik -->
                <a href="index.php" class="flex items-center space-x-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-600 to-indigo-500 flex items-center justify-center text-white shadow-md shadow-brand-500/20 group-hover:scale-105 transition-transform duration-200">
                        <i data-lucide="book-open-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span class="block text-base font-bold text-slate-900 tracking-tight leading-tight"><?= htmlspecialchars($config['app_name']) ?></span>
                        <span class="block text-xs font-medium text-slate-500 truncate max-w-[200px] sm:max-w-none"><?= htmlspecialchars($config['okul_adi']) ?></span>
                    </div>
                </a>

                <!-- Sag Taraf: Ogretmen Girisi & Bilgi -->
                <div class="flex items-center space-x-2">
                    <a href="admin/index.php" class="inline-flex items-center space-x-1.5 px-3 py-1.5 text-xs sm:text-sm font-semibold text-slate-700 hover:text-brand-600 bg-slate-100 hover:bg-brand-50 border border-slate-200/80 rounded-lg transition-all duration-150">
                        <i data-lucide="shield-check" class="w-4 h-4 text-brand-600"></i>
                        <span>Öğretmen Paneli</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Bildirim Toast Kapsayicisi -->
    <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col space-y-2 pointer-events-none"></div>

    <!-- Ana Icerik -->
    <main class="flex-1 py-6 sm:py-10">
