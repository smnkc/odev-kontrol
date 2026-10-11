<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pageTitle = 'Sınıf Yönetimi - Öğretmen Paneli';
$allClasses = JsonDB::getAllClasses(false);
$allStudents = JsonDB::getStudents(false);
$allUploads = JsonDB::getUploads();

// Her sinifa ait ogrenci sayisi ve yukleme sayisi
$classStudentCounts = [];
foreach ($allStudents as $s) {
    $c = trim($s['sinif']);
    $classStudentCounts[$c] = ($classStudentCounts[$c] ?? 0) + 1;
}

$classUploadCounts = [];
foreach ($allUploads as $u) {
    $c = trim($u['sinif']);
    $classUploadCounts[$c] = ($classUploadCounts[$c] ?? 0) + 1;
}

include __DIR__ . '/navbar.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Baslik ve Yeni Sinif Ekle Butonu -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Sınıf Yönetimi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Sınıf adlarını düzenleyin, yeni sınıflar ekleyin veya ödev teslimine açıp kapatın</p>
        </div>
        <div>
            <button type="button" onclick="openAddClassModal()"
                class="inline-flex items-center space-x-2 px-4 py-2.5 text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 rounded-xl shadow-sm shadow-brand-500/25 active:scale-[0.98] transition-all">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>+ Yeni Sınıf Ekle</span>
            </button>
        </div>
    </div>

    <!-- Siniflar Grid Listesi -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($allClasses as $c): 
            $className = $c['ad'];
            $stCount = $classStudentCounts[$className] ?? 0;
            $upCount = $classUploadCounts[$className] ?? 0;
            $isActive = !isset($c['aktif']) || $c['aktif'] === true;
        ?>
            <div class="bg-white rounded-3xl border <?= $isActive ? 'border-slate-200/80 shadow-xs' : 'border-slate-200/50 bg-slate-50/50 opacity-80' ?> p-6 flex flex-col justify-between transition-all hover:shadow-md">
                <div>
                    <!-- Ust Durum Rozeti & Toggle -->
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-2">
                            <div class="w-10 h-10 rounded-xl <?= $isActive ? 'bg-brand-50 text-brand-600' : 'bg-slate-200 text-slate-500' ?> flex items-center justify-center font-bold">
                                <i data-lucide="graduation-cap" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-400">Şube / Alan</span>
                                <p class="text-[11px] text-slate-600 font-medium"><?= htmlspecialchars($c['program'] ?: 'Genel Program') ?></p>
                            </div>
                        </div>

                        <!-- Aktif / Pasif Rozeti / Anahtari -->
                        <button type="button" onclick="toggleClassActive('<?= htmlspecialchars(addslashes($className)) ?>', <?= $isActive ? 'false' : 'true' ?>)"
                            title="Tıklayarak aktif/pasif yapabilirsiniz"
                            class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors <?= $isActive ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $isActive ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <span><?= $isActive ? 'Aktif' : 'Pasif' ?></span>
                        </button>
                    </div>

                    <!-- Sinif Adi -->
                    <h2 class="text-xl font-black text-slate-900 tracking-tight flex items-center justify-between">
                        <span><?= htmlspecialchars($className) ?></span>
                        <span class="text-xs font-semibold text-slate-400"><?= $stCount ?> Öğrenci</span>
                    </h2>

                    <!-- Bilgi Kutusu -->
                    <div class="mt-4 p-3 bg-slate-50 rounded-xl text-xs space-y-1.5 border border-slate-100">
                        <div class="flex justify-between text-slate-600">
                            <span>Kayıtlı Öğrenci:</span>
                            <a href="ogrenciler.php?sinif=<?= urlencode($className) ?>" class="font-bold text-brand-600 hover:underline">
                                <?= $stCount ?> Öğrenci &rarr;
                            </a>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Teslim Edilen Ödev:</span>
                            <span class="font-bold text-slate-900"><?= $upCount ?> Ödev</span>
                        </div>
                        <div class="flex justify-between text-slate-500 text-[11px]">
                            <span>Klasör:</span>
                            <span class="font-mono text-slate-700 font-semibold truncate max-w-[150px]">uploads/siniflar/<?= htmlspecialchars(sanitize_folder_name($className)) ?>/</span>
                        </div>
                    </div>
                </div>

                <!-- Aksiyon Butonlari -->
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center gap-2">
                    <button type="button" onclick="openEditClassModal('<?= htmlspecialchars(addslashes($className)) ?>', '<?= htmlspecialchars(addslashes($c['program'] ?? '')) ?>', <?= $isActive ? 'true' : 'false' ?>)"
                        class="flex-1 py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-brand-50 text-slate-700 hover:text-brand-700 font-bold text-xs flex items-center justify-center space-x-1.5 transition-colors">
                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        <span>Sınıfı Düzenle</span>
                    </button>
                    <button type="button" onclick="confirmDeleteClass('<?= htmlspecialchars(addslashes($className)) ?>', <?= $stCount ?>)"
                        class="p-2.5 rounded-xl bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors" title="Sınıfı Sil">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- SINIF EKLE / DUZENLE MODALI -->
<div id="classModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-left animate-in fade-in zoom-in-95 duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 id="classModalTitle" class="text-base font-bold text-slate-900">Sınıf Bilgilerini Düzenle</h3>
            <button type="button" onclick="closeClassModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="classForm" class="mt-5 space-y-4">
            <input type="hidden" id="classOldAd" name="old_ad" value="">

            <div>
                <label for="classInputAd" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Sınıf Adı <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="classInputAd" name="ad" required placeholder="Örn: 10-A veya 11-E"
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                <p class="text-[11px] text-slate-400 mt-1">Sınıf adını değiştirdiğinizde, bu sınıftaki tüm öğrencilerin sınıfı ve klasörü otomatik olarak güncellenir.</p>
            </div>

            <div>
                <label for="classInputProgram" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Program / Alan (İsteğe bağlı)
                </label>
                <input type="text" id="classInputProgram" name="program" placeholder="Örn: Fen ve Sosyal Bilimler veya İmam Hatip Programı"
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>

            <div class="pt-2">
                <label class="flex items-center space-x-2.5 cursor-pointer select-none">
                    <input type="checkbox" id="classInputAktif" name="aktif" value="1" checked
                        class="w-4 h-4 rounded text-brand-600 focus:ring-brand-500 border-slate-300">
                    <span class="text-xs font-semibold text-slate-800">Bu sınıf aktif olsun (Öğrenci ana sayfasında görünsün)</span>
                </label>
            </div>

            <div class="pt-4 flex gap-2">
                <button type="button" onclick="closeClassModal()"
                    class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    İptal
                </button>
                <button type="submit" id="saveClassBtn"
                    class="flex-1 py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-500/20 transition-all">
                    Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const classModal = document.getElementById('classModal');
const classModalTitle = document.getElementById('classModalTitle');
const classOldAd = document.getElementById('classOldAd');
const classInputAd = document.getElementById('classInputAd');
const classInputProgram = document.getElementById('classInputProgram');
const classInputAktif = document.getElementById('classInputAktif');

function openAddClassModal() {
    classModalTitle.textContent = 'Yeni Sınıf Ekle';
    classOldAd.value = '';
    classInputAd.value = '';
    classInputProgram.value = '';
    classInputAktif.checked = true;
    classModal.classList.remove('hidden');
    lucide.createIcons({ root: classModal });
}

function openEditClassModal(name, program, isActive) {
    classModalTitle.textContent = `'${name}' Sınıfını Düzenle`;
    classOldAd.value = name;
    classInputAd.value = name;
    classInputProgram.value = program || '';
    classInputAktif.checked = isActive;
    classModal.classList.remove('hidden');
    lucide.createIcons({ root: classModal });
}

function closeClassModal() {
    classModal.classList.add('hidden');
}

// Sinif Kaydet (Ekle / Duzenle)
document.getElementById('classForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('api.php?action=save_class', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeClassModal();
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(data.message || 'Sınıf kaydedilemedi.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    }
});

// Hizli Aktif / Pasif Gecisi
async function toggleClassActive(className, newStatus) {
    try {
        const formData = new FormData();
        formData.append('ad', className);
        formData.append('aktif', newStatus ? '1' : '0');

        const res = await fetch('api.php?action=toggle_class_active', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 500);
        } else {
            showToast(data.message || 'Durum değiştirilemedi.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası.', 'error');
    }
}

// Sinif Silme
async function confirmDeleteClass(className, studentCount) {
    let msg = `'${className}' sınıfını silmek istediğinizden emin misiniz?`;
    if (studentCount > 0) {
        msg += `\n\nDikkat: Bu sınıfta kayıtlı ${studentCount} öğrenci bulunmaktadır!`;
    }

    if (!confirm(msg)) return;

    try {
        const formData = new FormData();
        formData.append('ad', className);

        const res = await fetch('api.php?action=delete_class', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(data.message || 'Silme işlemi başarısız.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası.', 'error');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
