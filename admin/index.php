<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pageTitle = 'Son Hareketler & Genel Bakış - Öğretmen Paneli';
$stats = JsonDB::getStats();
$uploads = JsonDB::getUploads();
$classes = JsonDB::getClasses(false);

include __DIR__ . '/navbar.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Ust Baslik Alani -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Son Hareketler & İstatistikler</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Öğrencilerin yüklediği en güncel ödevlerin listesi ve teslim hareketleri</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="siniflar.php" class="inline-flex items-center space-x-2 px-3.5 py-2 text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 rounded-xl border border-brand-200/60 transition-colors">
                <i data-lucide="graduation-cap" class="w-4 h-4"></i>
                <span>Sınıf Yönetimi</span>
            </a>
            <a href="dosyalar.php" class="inline-flex items-center space-x-2 px-3.5 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl border border-slate-200/60 transition-colors">
                <i data-lucide="folder-archive" class="w-4 h-4"></i>
                <span>Klasörler & İndir</span>
            </a>
            <a href="ayarlar.php#danger" class="inline-flex items-center space-x-2 px-3.5 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-xl border border-rose-200/60 transition-colors">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                <span>Sistemi Sıfırla</span>
            </a>
        </div>
    </div>

    <!-- Istatistik Kartlari -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- 1. Toplam Odev -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Toplam Ödev</span>
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i data-lucide="file-check" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-slate-900 mt-3"><?= number_format($stats['total_uploads']) ?></p>
            <p class="text-[11px] text-slate-500 mt-1">Sisteme teslim edilen toplam ödev</p>
        </div>

        <!-- 2. Bugun Yuklenen -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Bugün Yüklenen</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-emerald-600 mt-3"><?= number_format($stats['today_uploads']) ?></p>
            <p class="text-[11px] text-slate-500 mt-1">Son 24 saat içindeki hareket</p>
        </div>

        <!-- 3. Kayitli Ogrenci -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Kayıtlı Öğrenci</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-slate-900 mt-3"><?= number_format($stats['total_students']) ?></p>
            <p class="text-[11px] text-slate-500 mt-1"><?= $stats['total_classes'] ?> aktif sınıfta toplam öğrenci</p>
        </div>

        <!-- 4. Toplam Boyut -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Depolama Alanı</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="hard-drive" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl sm:text-3xl font-black text-purple-700 mt-3"><?= $stats['total_storage'] ?></p>
            <p class="text-[11px] text-slate-500 mt-1">Sunucuda kaplanan toplam alan</p>
        </div>
    </div>

    <!-- Son Hareketler Listesi & Filtreleme -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/40 overflow-hidden">
        <!-- Tablo Ust Filtre Cubugu -->
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center">
                    <i data-lucide="list-filter" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">En Son Yüklenen Ödevler</h2>
                    <p class="text-xs text-slate-500">Kim ne zaman ne yüklemiş anlık takip tablosu</p>
                </div>
            </div>

            <!-- Filtreler -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Sinif Filtresi -->
                <select id="filterClass"
                    class="py-2 pl-3 pr-8 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Tüm Sınıflar</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Tur Filtresi -->
                <select id="filterType"
                    class="py-2 pl-3 pr-8 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Tüm Türler</option>
                    <option value="dosya">Dosya</option>
                    <option value="metin">Metin (PDF)</option>
                </select>

                <!-- Arama Kutusu -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </div>
                    <input type="text" id="searchInput" placeholder="Öğrenci veya dosya ara..."
                        class="pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>
        </div>

        <!-- Hareket Tablosu (Masaustu) -->
        <div class="hidden sm:block overflow-x-auto w-full">
            <table class="w-full min-w-[760px] text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-6 whitespace-nowrap">Tarih / Saat</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Sınıf</th>
                        <th class="py-3.5 px-4 min-w-[150px]">Öğrenci No & İsim</th>
                        <th class="py-3.5 px-4 min-w-[150px]">Dosya Adı</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Boyut</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Tür</th>
                        <th class="py-3.5 px-6 text-right whitespace-nowrap">İşlemler</th>
                    </tr>
                </thead>
                <tbody id="uploadsTableBody" class="divide-y divide-slate-100 font-medium text-slate-700">
                    <?php if (empty($uploads)): ?>
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300"></i>
                                Henüz hiçbir öğrenci ödev yüklemedi.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($uploads as $up): ?>
                            <tr class="hover:bg-slate-50/80 transition-colors upload-row"
                                data-class="<?= htmlspecialchars($up['sinif']) ?>"
                                data-type="<?= htmlspecialchars($up['tur']) ?>"
                                data-search="<?= htmlspecialchars(strtolower($up['no'] . ' ' . $up['ad_soyad'] . ' ' . $up['dosya_adi'])) ?>">
                                
                                <td class="py-4 px-6 text-slate-500 whitespace-nowrap">
                                    <?= htmlspecialchars($up['tarih_saat'] ?? date('d.m.Y H:i', $up['timestamp'])) ?>
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-brand-50 text-brand-700 border border-brand-200/60">
                                        <?= htmlspecialchars($up['sinif']) ?>
                                    </span>
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap font-bold text-slate-900">
                                    <span class="text-slate-400 font-normal mr-1">#<?= htmlspecialchars($up['no']) ?></span>
                                    <?= htmlspecialchars($up['ad_soyad']) ?>
                                </td>

                                <td class="py-4 px-4 text-slate-800 font-mono text-[11px]">
                                    <span class="truncate max-w-[200px] block" title="<?= htmlspecialchars($up['dosya_adi']) ?>">
                                        <?= htmlspecialchars($up['dosya_adi']) ?>
                                    </span>
                                </td>

                                <td class="py-4 px-4 text-slate-500 whitespace-nowrap">
                                    <?= htmlspecialchars($up['dosya_boyutu_fmt'] ?? format_bytes($up['dosya_boyutu'] ?? 0)) ?>
                                </td>

                                <td class="py-4 px-4 whitespace-nowrap">
                                    <?php if ($up['tur'] === 'metin'): ?>
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                                            <i data-lucide="file-text" class="w-3 h-3"></i>
                                            <span>Metin &rarr; PDF</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                            <i data-lucide="file" class="w-3 h-3"></i>
                                            <span>Dosya</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-2">
                                    <a href="../<?= htmlspecialchars($up['dosya_yolu']) ?>" target="_blank" download
                                        class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-brand-50 text-slate-700 hover:text-brand-600 font-bold transition-colors">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        <span>İndir</span>
                                    </a>
                                    <button type="button" onclick="confirmDeleteUpload('<?= htmlspecialchars($up['id']) ?>', '<?= htmlspecialchars($up['ad_soyad']) ?>')"
                                        class="inline-flex items-center p-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobil Hareket Kartlari -->
        <div class="sm:hidden divide-y divide-slate-100" id="uploadsMobileList">
            <?php if (empty($uploads)): ?>
                <div class="p-8 text-center text-slate-400 text-xs">
                    Henüz hiçbir öğrenci ödev yüklemedi.
                </div>
            <?php else: ?>
                <?php foreach ($uploads as $up): ?>
                    <div class="p-4 space-y-2.5 upload-row"
                        data-class="<?= htmlspecialchars($up['sinif']) ?>"
                        data-type="<?= htmlspecialchars($up['tur']) ?>"
                        data-search="<?= htmlspecialchars(strtolower($up['no'] . ' ' . $up['ad_soyad'] . ' ' . $up['dosya_adi'])) ?>">
                        
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-brand-50 text-brand-700">
                                <?= htmlspecialchars($up['sinif']) ?>
                            </span>
                            <span class="text-[11px] text-slate-400">
                                <?= htmlspecialchars($up['tarih_saat'] ?? date('d.m.Y H:i', $up['timestamp'])) ?>
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-bold text-slate-900">
                                <span class="text-slate-400 font-normal mr-1">#<?= htmlspecialchars($up['no']) ?></span>
                                <?= htmlspecialchars($up['ad_soyad']) ?>
                            </p>
                            <p class="text-xs font-mono text-slate-600 mt-0.5 break-all">
                                <?= htmlspecialchars($up['dosya_adi']) ?>
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-50 text-xs">
                            <span class="text-slate-400 text-[11px]">
                                <?= htmlspecialchars($up['dosya_boyutu_fmt'] ?? format_bytes($up['dosya_boyutu'] ?? 0)) ?>
                                (<?= $up['tur'] === 'metin' ? 'Metin' : 'Dosya' ?>)
                            </span>
                            <div class="flex items-center space-x-2">
                                <a href="../<?= htmlspecialchars($up['dosya_yolu']) ?>" target="_blank" download
                                    class="inline-flex items-center space-x-1 px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700 font-bold text-xs">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    <span>İndir</span>
                                </a>
                                <button type="button" onclick="confirmDeleteUpload('<?= htmlspecialchars($up['id']) ?>', '<?= htmlspecialchars($up['ad_soyad']) ?>')"
                                    class="p-1.5 rounded-lg bg-rose-50 text-rose-600">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Silme Onay Modali -->
<div id="deleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl text-center">
        <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="alert-triangle" class="w-6 h-6"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900">Ödevi Silmek İstiyor musunuz?</h3>
        <p class="text-xs text-slate-500 mt-1" id="deleteStudentNameText">-</p>
        <p class="text-[11px] text-rose-600 font-medium mt-1">Bu işlem dosyasını sunucudan kalıcı olarak silecektir.</p>

        <div class="mt-5 flex gap-2">
            <button type="button" onclick="closeDeleteModal()" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200">
                Vazgeç
            </button>
            <button type="button" id="confirmDeleteBtn" class="flex-1 py-2.5 px-4 rounded-xl bg-rose-600 text-white font-bold text-xs hover:bg-rose-700">
                Evet, Sil
            </button>
        </div>
    </div>
</div>

<script>
let currentDeleteId = null;

function confirmDeleteUpload(id, studentName) {
    currentDeleteId = id;
    document.getElementById('deleteStudentNameText').textContent = `${studentName} öğrencisine ait ödev`;
    document.getElementById('deleteModal').classList.remove('hidden');
    lucide.createIcons({ root: document.getElementById('deleteModal') });
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    currentDeleteId = null;
}

document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
    if (!currentDeleteId) return;

    try {
        const formData = new FormData();
        formData.append('upload_id', currentDeleteId);

        const res = await fetch('api.php?action=delete_upload', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeDeleteModal();
            showToast('Ödev başarıyla silindi.', 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(data.message || 'Silme işlemi başarısız.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    }
});

// Filtreleme ve Arama
const filterClass = document.getElementById('filterClass');
const filterType = document.getElementById('filterType');
const searchInput = document.getElementById('searchInput');
const rows = document.querySelectorAll('.upload-row');

function applyFilters() {
    const selectedClass = filterClass.value.toLowerCase().trim();
    const selectedType = filterType.value.toLowerCase().trim();
    const query = searchInput.value.toLowerCase().trim();

    rows.forEach(r => {
        const rClass = (r.getAttribute('data-class') || '').toLowerCase();
        const rType = (r.getAttribute('data-type') || '').toLowerCase();
        const rSearch = (r.getAttribute('data-search') || '').toLowerCase();

        const matchClass = !selectedClass || rClass === selectedClass;
        const matchType = !selectedType || rType === selectedType;
        const matchSearch = !query || rSearch.includes(query);

        if (matchClass && matchType && matchSearch) {
            r.classList.remove('hidden');
        } else {
            r.classList.add('hidden');
        }
    });
}

filterClass.addEventListener('change', applyFilters);
filterType.addEventListener('change', applyFilters);
searchInput.addEventListener('input', applyFilters);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
