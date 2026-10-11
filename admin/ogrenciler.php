<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pageTitle = 'Öğrenci Yönetimi - Öğretmen Paneli';
$allStudents = JsonDB::getStudents(false);
$classes = JsonDB::getClasses(false);
$uploads = JsonDB::getUploads();

// Hangi ogrencilerin odev yukledigini haritalandir
$uploadedStudents = [];
foreach ($uploads as $u) {
    $key = trim($u['sinif']) . '-' . trim($u['no']);
    $uploadedStudents[$key] = true;
}

include __DIR__ . '/navbar.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Baslik ve Aksiyon Butonlari -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Öğrenci Yönetimi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Öğrencilerin numara, ad, soyad ve sınıf bilgilerini güncelleyin veya yeni öğrenci ekleyin</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="openBulkModal()"
                class="inline-flex items-center space-x-1.5 px-3.5 py-2 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl shadow-xs transition-colors">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                <span>Toplu İçe Aktar (e-Okul)</span>
            </button>
            <button type="button" onclick="openAddStudentModal()"
                class="inline-flex items-center space-x-1.5 px-4 py-2 text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 rounded-xl shadow-sm shadow-brand-500/20 transition-all">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>+ Yeni Öğrenci Ekle</span>
            </button>
        </div>
    </div>

    <!-- Filtreleme Cubugu -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 mb-6 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center space-x-2 w-full sm:w-auto">
            <span class="text-xs font-bold text-slate-500 whitespace-nowrap">Sınıf:</span>
            <div class="relative w-full sm:w-auto">
                <select id="studentClassFilter"
                    class="w-full sm:w-auto py-2.5 pl-3.5 pr-9 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none cursor-pointer">
                    <option value="">Tüm Sınıflar (<?= count($allStudents) ?> Öğrenci)</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= (isset($_GET['sinif']) && $_GET['sinif'] === $c) ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                </div>
            </div>
        </div>

        <div class="relative w-full sm:w-72">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </div>
            <input type="text" id="studentSearchInput" placeholder="Numara veya ad soyad ile ara..."
                class="w-full pl-9 pr-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
    </div>

    <!-- Ogrenci Listesi Tablosu -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/40 overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="w-full min-w-[700px] text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        <th class="py-3.5 px-4 sm:px-6 w-28 whitespace-nowrap">Öğrenci No</th>
                        <th class="py-3.5 px-4 min-w-[150px]">Adı Soyadı</th>
                        <th class="py-3.5 px-4 w-32 whitespace-nowrap">Sınıf</th>
                        <th class="py-3.5 px-4 min-w-[150px]">Program / Dal</th>
                        <th class="py-3.5 px-4 w-32 whitespace-nowrap">Ödev Durumu</th>
                        <th class="py-3.5 px-4 sm:px-6 text-right w-28 whitespace-nowrap">İşlemler</th>
                    </tr>
                </thead>
                <tbody id="studentTableBody" class="divide-y divide-slate-100 font-medium text-slate-700">
                    <?php foreach ($allStudents as $s): 
                        $hasUploaded = isset($uploadedStudents[trim($s['sinif']) . '-' . trim($s['no'])]);
                    ?>
                        <tr class="hover:bg-slate-50/80 transition-colors student-row"
                            data-class="<?= htmlspecialchars($s['sinif']) ?>"
                            data-search="<?= htmlspecialchars(strtolower($s['no'] . ' ' . $s['ad'] . ' ' . $s['soyad'] . ' ' . $s['sinif'])) ?>"
                            data-no="<?= htmlspecialchars($s['no']) ?>"
                            data-ad="<?= htmlspecialchars($s['ad']) ?>"
                            data-soyad="<?= htmlspecialchars($s['soyad']) ?>"
                            data-program="<?= htmlspecialchars($s['program'] ?? '') ?>">
                            
                            <td class="py-3.5 px-4 sm:px-6 font-bold text-slate-900 whitespace-nowrap">
                                #<?= htmlspecialchars($s['no']) ?>
                            </td>

                            <td class="py-3.5 px-4 font-bold text-slate-800">
                                <span class="block truncate max-w-[180px]" title="<?= htmlspecialchars($s['ad_soyad']) ?>">
                                    <?= htmlspecialchars($s['ad_soyad']) ?>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold bg-brand-50 text-brand-700 border border-brand-200/60">
                                    <?= htmlspecialchars($s['sinif']) ?>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 text-slate-500">
                                <span class="block truncate max-w-[180px] text-xs" title="<?= htmlspecialchars($s['program'] ?? '-') ?>">
                                    <?= htmlspecialchars($s['program'] ?? '-') ?>
                                </span>
                            </td>

                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <?php if ($hasUploaded): ?>
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                        <span>Yüklendi</span>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        <span>Yüklemedi</span>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" onclick="openEditStudentModal(this)"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-brand-50 text-slate-700 hover:text-brand-600 font-bold text-[11px] transition-colors">
                                    <i data-lucide="pencil" class="w-3 h-3"></i>
                                    <span>Düzenle</span>
                                </button>
                                <button type="button" onclick="confirmDeleteStudent('<?= htmlspecialchars(addslashes($s['sinif'])) ?>', '<?= htmlspecialchars(addslashes($s['no'])) ?>', '<?= htmlspecialchars(addslashes($s['ad_soyad'])) ?>')"
                                    class="inline-flex items-center p-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 transition-colors">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- OGRENCI EKLE / DUZENLE MODALI -->
<div id="studentModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-left animate-in fade-in zoom-in-95 duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <h3 id="modalTitle" class="text-lg font-bold text-slate-900">Öğrenci Bilgilerini Düzenle</h3>
            <button type="button" onclick="closeStudentModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="studentForm" class="mt-5 space-y-4">
            <div>
                <label for="inputNo" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Öğrenci Numarası <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="inputNo" name="no" required
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="inputAd" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Adı <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="inputAd" name="ad" required
                        class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
                <div>
                    <label for="inputSoyad" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Soyadı <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="inputSoyad" name="soyad" required
                        class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>
            </div>

            <div>
                <label for="inputSinif" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Sınıfı <span class="text-rose-500">*</span>
                </label>
                <input list="classesDatalist" type="text" id="inputSinif" name="sinif" required placeholder="Mevcut sınıflardan seçin veya yeni sınıf yazın..."
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                <datalist id="classesDatalist">
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div>
                <label for="inputProgram" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Program / Alan (İsteğe bağlı)
                </label>
                <input type="text" id="inputProgram" name="program" placeholder="Örn: Fen ve Sosyal Bilimler"
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
            </div>

            <div class="pt-3 flex gap-2">
                <button type="button" onclick="closeStudentModal()"
                    class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    İptal
                </button>
                <button type="submit" id="saveStudentBtn"
                    class="flex-1 py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-500/20 transition-all">
                    Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<!-- TOPLU ICE AKTARMA MODALI -->
<div id="bulkModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl text-left animate-in fade-in zoom-in-95 duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900">Toplu Öğrenci Ekle (e-Okul / Excel)</h3>
                <p class="text-xs text-slate-500">Her satıra bir öğrenci yazınız</p>
            </div>
            <button type="button" onclick="closeBulkModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="bulkForm" class="mt-4 space-y-4">
            <div>
                <label for="bulkDefaultSinif" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Varsayılan Sınıf (Satırda sınıf belirtilmemişse geçerli olur)
                </label>
                <input type="text" id="bulkDefaultSinif" name="default_sinif" placeholder="Örn: 10-A"
                    class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800">
            </div>

            <div>
                <label for="bulkText" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Öğrenci Listesi
                </label>
                <textarea id="bulkText" name="bulk_text" rows="8" required
                    placeholder="Örnek Formatlar:
123, Ahmet Yılmaz, 10-A
124	Zeynep Yılmaz	10-B
125 Ayşe Demir"
                    class="w-full p-3 font-mono text-xs bg-slate-50 border border-slate-200 rounded-xl text-slate-800 leading-relaxed"></textarea>
                <p class="text-[11px] text-slate-400 mt-1">Excel'den veya e-Okul listesinden kopyalayıp doğrudan yapıştırabilirsiniz (virgül veya sekme desteklenir).</p>
            </div>

            <div class="pt-2 flex gap-2">
                <button type="button" onclick="closeBulkModal()"
                    class="flex-1 py-3 px-4 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs">
                    İptal
                </button>
                <button type="submit" id="bulkSubmitBtn"
                    class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-500/20">
                    İçe Aktar ve Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Filtreleme ve Arama
const studentClassFilter = document.getElementById('studentClassFilter');
const studentSearchInput = document.getElementById('studentSearchInput');
const studentRows = document.querySelectorAll('.student-row');

function filterStudents() {
    const sClass = studentClassFilter.value.toLowerCase().trim();
    const query = studentSearchInput.value.toLowerCase().trim();

    studentRows.forEach(r => {
        const rowClass = (r.getAttribute('data-class') || '').toLowerCase();
        const rowSearch = (r.getAttribute('data-search') || '').toLowerCase();

        const matchClass = !sClass || rowClass === sClass;
        const matchSearch = !query || rowSearch.includes(query);

        if (matchClass && matchSearch) {
            r.classList.remove('hidden');
        } else {
            r.classList.add('hidden');
        }
    });
}

studentClassFilter.addEventListener('change', filterStudents);
studentSearchInput.addEventListener('input', filterStudents);

// Modal Islemleri
const studentModal = document.getElementById('studentModal');
const modalTitle = document.getElementById('modalTitle');
const inputNo = document.getElementById('inputNo');
const inputAd = document.getElementById('inputAd');
const inputSoyad = document.getElementById('inputSoyad');
const inputSinif = document.getElementById('inputSinif');
const inputProgram = document.getElementById('inputProgram');

function openAddStudentModal() {
    modalTitle.textContent = 'Yeni Öğrenci Ekle';
    inputNo.value = '';
    inputAd.value = '';
    inputSoyad.value = '';
    inputSinif.value = studentClassFilter.value || '';
    inputProgram.value = '';
    studentModal.classList.remove('hidden');
    lucide.createIcons({ root: studentModal });
}

function openEditStudentModal(btn) {
    const row = btn.closest('.student-row');
    modalTitle.textContent = 'Öğrenci Bilgilerini Düzenle';
    inputNo.value = row.getAttribute('data-no');
    inputAd.value = row.getAttribute('data-ad');
    inputSoyad.value = row.getAttribute('data-soyad');
    inputSinif.value = row.getAttribute('data-class');
    inputProgram.value = row.getAttribute('data-program');
    studentModal.classList.remove('hidden');
    lucide.createIcons({ root: studentModal });
}

function closeStudentModal() {
    studentModal.classList.add('hidden');
}

document.getElementById('studentForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('api.php?action=save_student', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeStudentModal();
            showToast('Öğrenci bilgileri kaydedildi.', 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(data.message || 'Kaydetme başarısız.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası.', 'error');
    }
});

// Ogrenci Silme
async function confirmDeleteStudent(sinif, no, adSoyad) {
    if (!confirm(`${no} - ${adSoyad} öğrencisini silmek istediğinizden emin misiniz?`)) return;

    try {
        const formData = new FormData();
        formData.append('sinif', sinif);
        formData.append('no', no);

        const res = await fetch('api.php?action=delete_student', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showToast('Öğrenci silindi.', 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            showToast(data.message || 'Silinemedi.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası.', 'error');
    }
}

// Toplu Ice Aktar
const bulkModal = document.getElementById('bulkModal');
function openBulkModal() {
    bulkModal.classList.remove('hidden');
    lucide.createIcons({ root: bulkModal });
}
function closeBulkModal() {
    bulkModal.classList.add('hidden');
}

document.getElementById('bulkForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('api.php?action=bulk_import', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeBulkModal();
            showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(data.message || 'İçe aktarma hatası.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası.', 'error');
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
