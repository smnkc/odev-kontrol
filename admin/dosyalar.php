<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pageTitle = 'Sınıf Klasörleri & Dosyalar - Öğretmen Paneli';
$classes = JsonDB::getClasses(false);

// Her sinifin yukleme klasorunu tara
$classFoldersData = [];

foreach ($classes as $c) {
    $folderName = sanitize_folder_name($c);
    $dir = CLASSES_UPLOAD_DIR . '/' . $folderName;
    
    $files = [];
    $totalSize = 0;

    if (is_dir($dir)) {
        $scan = scandir($dir);
        foreach ($scan as $f) {
            if ($f === '.' || $f === '..' || $f === '.gitkeep') continue;
            $fullPath = $dir . '/' . $f;
            if (is_file($fullPath)) {
                $size = filesize($fullPath);
                $totalSize += $size;
                $files[] = [
                    'name' => $f,
                    'size' => $size,
                    'size_fmt' => format_bytes($size),
                    'mtime' => filemtime($fullPath),
                    'rel_path' => 'uploads/siniflar/' . $folderName . '/' . $f
                ];
            }
        }
    }

    $classFoldersData[$c] = [
        'folder_name' => $folderName,
        'count' => count($files),
        'total_size_fmt' => format_bytes($totalSize),
        'files' => $files
    ];
}

include __DIR__ . '/navbar.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Baslik Alani -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Sınıf Klasörleri & Arşiv</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Sınıf bazında yüklenen ödev dosyalarını inceleyin veya tüm sınıf ödevlerini tek tıkla ZIP olarak indirin</p>
        </div>
    </div>

    <!-- Sinif Klasorleri Grid Gorunumu -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($classFoldersData as $className => $data): ?>
            <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
                <div>
                    <!-- Klasor Baslik Karti -->
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center border border-brand-100 shadow-xs">
                            <i data-lucide="folder" class="w-6 h-6"></i>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                            <?= $data['count'] ?> Ödev Dosyası
                        </span>
                    </div>

                    <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($className) ?> Sınıfı</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Klasör: <span class="font-mono text-slate-700 font-semibold">uploads/siniflar/<?= htmlspecialchars($data['folder_name']) ?>/</span></p>

                    <div class="mt-4 p-3 bg-slate-50 rounded-xl text-xs text-slate-600 flex justify-between">
                        <span>Toplam Dosya Boyutu:</span>
                        <span class="font-bold text-slate-900"><?= $data['total_size_fmt'] ?></span>
                    </div>

                    <!-- Dosya Onizleme Listesi (Varsa son 3 dosya) -->
                    <?php if (!empty($data['files'])): ?>
                        <div class="mt-4 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase text-slate-400 tracking-wider">Yüklenen Dosyalar:</p>
                            <div class="max-h-36 overflow-y-auto space-y-1 pr-1 text-xs">
                                <?php foreach ($data['files'] as $f): ?>
                                    <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 hover:bg-slate-100 transition-colors">
                                        <a href="../<?= htmlspecialchars($f['rel_path']) ?>" target="_blank" download class="font-mono text-slate-800 hover:text-brand-600 truncate max-w-[180px] font-medium" title="<?= htmlspecialchars($f['name']) ?>">
                                            <?= htmlspecialchars($f['name']) ?>
                                        </a>
                                        <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap"><?= $f['size_fmt'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="mt-4 text-xs text-slate-400 italic">Bu sınıfa ait henüz yüklenmiş dosya yok.</p>
                    <?php endif; ?>
                </div>

                <!-- ZIP Indirme Butonu -->
                <div class="mt-6 pt-4 border-t border-slate-100">
                    <?php if ($data['count'] > 0): ?>
                        <a href="api.php?action=download_class_zip&sinif=<?= urlencode($className) ?>"
                            class="w-full py-3 px-4 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center space-x-2 border border-brand-200/80 transition-colors">
                            <i data-lucide="archive" class="w-4 h-4"></i>
                            <span>Tümünü ZIP Olarak İndir (<?= $data['count'] ?>)</span>
                        </a>
                    <?php else: ?>
                        <button disabled
                            class="w-full py-3 px-4 rounded-xl bg-slate-100 text-slate-400 font-bold text-xs flex items-center justify-center space-x-2 cursor-not-allowed">
                            <i data-lucide="archive" class="w-4 h-4"></i>
                            <span>İndirilecek Dosya Yok</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
