<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$sinif = trim($_GET['sinif'] ?? '');
$no = trim($_GET['no'] ?? '');

if (empty($sinif) || empty($no)) {
    header('Location: index.php');
    exit;
}

$student = JsonDB::getStudent($sinif, $no, true);
if (!$student) {
    header('Location: index.php?error=not_found');
    exit;
}

$config = JsonDB::getConfig();
$pageTitle = 'Ödevini Yükle - ' . htmlspecialchars($student['ad_soyad']);

include __DIR__ . '/includes/header.php';
?>

<div class="max-w-xl mx-auto px-4 sm:px-6">
    <!-- Ogrenci Bilgi Karti (Baslik Alani) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-4 sm:p-5 mb-6 flex items-center justify-between">
        <div class="flex items-center space-x-3.5">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-tr from-brand-600 to-indigo-500 text-white font-bold text-lg flex items-center justify-center shadow-md shadow-brand-500/20">
                <?= mb_substr($student['ad'], 0, 1) . mb_substr($student['soyad'], 0, 1) ?>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-bold text-slate-900 leading-tight"><?= htmlspecialchars($student['ad_soyad']) ?></h2>
                <div class="flex items-center space-x-2 mt-0.5 text-xs text-slate-500">
                    <span class="inline-flex items-center font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md border border-brand-200/50">
                        <?= htmlspecialchars($student['sinif']) ?> Sınıfı
                    </span>
                    <span>•</span>
                    <span>No: <strong class="text-slate-800 font-semibold"><?= htmlspecialchars($student['no']) ?></strong></span>
                </div>
            </div>
        </div>
        <a href="index.php" class="text-xs font-semibold text-slate-500 hover:text-brand-600 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 border border-transparent hover:border-slate-200 transition-all">
            Değiştir
        </a>
    </div>

    <!-- Ana Odev Yukleme Karti -->
    <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/50 border border-slate-200/80 p-6 sm:p-8">
        <!-- Yukleme Yontemi Sekmeleri (Dosya vs Metin) -->
        <div class="flex p-1 bg-slate-100 rounded-xl mb-6">
            <button type="button" id="tabFileBtn" onclick="switchTab('file')"
                class="flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all bg-white text-slate-900 shadow-sm">
                <i data-lucide="file-up" class="w-4 h-4 text-brand-600"></i>
                <span>Dosya Olarak Yükle</span>
            </button>
            <button type="button" id="tabTextBtn" onclick="switchTab('text')"
                class="flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all text-slate-600 hover:text-slate-900">
                <i data-lucide="file-text" class="w-4 h-4 text-slate-500"></i>
                <span>Metin Olarak Yapıştır</span>
            </button>
        </div>

        <!-- 1. SEÇENEK: DOSYA YÜKLEME FORMU -->
        <div id="fileUploadSection">
            <form id="fileUploadForm" class="space-y-5">
                <input type="hidden" name="sinif" value="<?= htmlspecialchars($student['sinif']) ?>">
                <input type="hidden" name="no" value="<?= htmlspecialchars($student['no']) ?>">

                <!-- Drag & Drop / Tikla Sec Alani -->
                <div id="dropZone"
                    class="drop-zone relative rounded-2xl p-6 sm:p-8 text-center cursor-pointer bg-slate-50 hover:bg-indigo-50/40 transition-all border-2 border-dashed border-slate-300">
                    <input type="file" id="fileInput" name="homework_file" class="hidden"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.7z,.jpg,.jpeg,.png,.txt">
                    
                    <div id="dropPrompt">
                        <div class="w-14 h-14 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center mx-auto mb-3 shadow-sm border border-brand-100">
                            <i data-lucide="cloud-upload" class="w-7 h-7"></i>
                        </div>
                        <p class="text-sm font-bold text-slate-800">
                            Ödev dosyasını seçmek için tıklayın
                        </p>
                        <p class="text-xs text-slate-500 mt-1">veya dosyayı bu alana sürükleyip bırakın</p>
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-[11px] text-slate-600">
                            <span class="px-2 py-0.5 bg-slate-200/60 rounded">PDF</span>
                            <span class="px-2 py-0.5 bg-slate-200/60 rounded">Word</span>
                            <span class="px-2 py-0.5 bg-slate-200/60 rounded">Excel</span>
                            <span class="px-2 py-0.5 bg-slate-200/60 rounded">Resim</span>
                            <span class="px-2 py-0.5 bg-slate-200/60 rounded">ZIP</span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-2">Maksimum: <?= (int)($config['max_file_size_mb'] ?? 50) ?> MB</p>
                    </div>

                    <!-- Secilen Dosya Gorunumu -->
                    <div id="fileSelectedBox" class="hidden text-left bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3 truncate">
                                <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                                    <i data-lucide="check" class="w-5 h-5"></i>
                                </div>
                                <div class="truncate">
                                    <p id="selectedFileName" class="text-sm font-bold text-slate-900 truncate">dosya_adi.pdf</p>
                                    <p id="selectedFileSize" class="text-xs text-slate-500 font-medium">0 KB</p>
                                </div>
                            </div>
                            <button type="button" id="removeFileBtn" class="text-slate-400 hover:text-rose-500 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bilgilendirme Kutusu -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 text-xs text-slate-600 flex items-center space-x-2">
                    <i data-lucide="info" class="w-4 h-4 text-brand-600 flex-shrink-0"></i>
                    <span>
                        Dosyanız otomatik olarak <strong><?= htmlspecialchars(generate_submission_filename($student['no'], $student['ad_soyad'], 'uzantı')) ?></strong> şeklinde isimlendirilecektir.
                    </span>
                </div>

                <!-- Yukle Butonu -->
                <button type="submit" id="fileSubmitBtn" disabled
                    class="w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed transition-all duration-200">
                    <i data-lucide="upload" class="w-5 h-5"></i>
                    <span>Dosyayı Yükle ve Tamamla</span>
                </button>
            </form>
        </div>

        <!-- 2. SEÇENEK: METİN YAPIŞTIRMA FORMU -->
        <div id="textUploadSection" class="hidden">
            <form id="textUploadForm" class="space-y-4">
                <input type="hidden" name="sinif" value="<?= htmlspecialchars($student['sinif']) ?>">
                <input type="hidden" name="no" value="<?= htmlspecialchars($student['no']) ?>">

                <div>
                    <label for="textContent" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Ödev Metninizi Yapıştırınız
                    </label>
                    <textarea id="textContent" name="text_content" rows="9" required
                        placeholder="Ödevinizi, cevabınızı veya metninizi buraya yapıştırınız veya yazınız..."
                        class="w-full p-4 text-sm bg-slate-50 border border-slate-200 rounded-xl font-normal text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all leading-relaxed"></textarea>
                    
                    <div class="flex items-center justify-between mt-1.5 text-xs text-slate-500">
                        <span id="charCount">0 karakter (Karakter Sınırı Yok)</span>
                        <span class="text-brand-600 font-medium flex items-center space-x-1">
                            <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                            <span>Otomatik PDF'e dönüştürülecektir</span>
                        </span>
                    </div>
                </div>

                <!-- Bilgilendirme Kutusu -->
                <div class="p-3 bg-indigo-50/60 rounded-xl border border-indigo-100 text-xs text-indigo-900 flex items-center space-x-2">
                    <i data-lucide="sparkles" class="w-4 h-4 text-brand-600 flex-shrink-0"></i>
                    <span>
                        Metniniz okul başlıklı resmi bir PDF belgesine dönüştürülüp sınıf klasörünüze kaydedilecektir.
                    </span>
                </div>

                <!-- Metin Gonder Butonu -->
                <button type="submit" id="textSubmitBtn" disabled
                    class="w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed transition-all duration-200">
                    <i data-lucide="file-up" class="w-5 h-5"></i>
                    <span>Metni PDF Yap ve Gönder</span>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- YUKLEME BASARILI MODALI -->
<div id="successModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-center transform transition-all animate-in fade-in zoom-in-95 duration-200">
        <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4 shadow-sm">
            <i data-lucide="check-circle" class="w-10 h-10"></i>
        </div>

        <h3 class="text-xl font-extrabold text-slate-900">Ödev Başarıyla Yüklendi!</h3>
        <p class="text-xs text-slate-500 mt-1">Ödeviniz sınıf klasörüne başarıyla kaydedildi.</p>

        <!-- Detay Tablosu -->
        <div class="mt-5 p-4 bg-slate-50 rounded-2xl border border-slate-200 text-left text-xs space-y-2.5">
            <div class="flex justify-between">
                <span class="text-slate-500">Öğrenci:</span>
                <span class="font-bold text-slate-800" id="modalStudent">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Sınıf:</span>
                <span class="font-bold text-slate-800" id="modalClass">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Kayıtlı Dosya Adı:</span>
                <span class="font-bold text-brand-700" id="modalFilename">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Boyut:</span>
                <span class="font-bold text-slate-800" id="modalFilesize">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Yükleme Türü:</span>
                <span class="font-bold text-slate-800" id="modalType">-</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Zaman:</span>
                <span class="font-bold text-slate-800" id="modalDate">-</span>
            </div>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row gap-2.5">
            <button type="button" onclick="window.location.href='index.php'"
                class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                Ana Sayfaya Dön
            </button>
            <button type="button" onclick="closeSuccessModal()"
                class="flex-1 py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition-colors">
                Yeni Ödev Yükle
            </button>
        </div>
    </div>
</div>

<script>
// Sekme Gecisleri
function switchTab(tab) {
    const fileSec = document.getElementById('fileUploadSection');
    const textSec = document.getElementById('textUploadSection');
    const tabFileBtn = document.getElementById('tabFileBtn');
    const tabTextBtn = document.getElementById('tabTextBtn');

    if (tab === 'file') {
        fileSec.classList.remove('hidden');
        textSec.classList.add('hidden');
        tabFileBtn.className = 'flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all bg-white text-slate-900 shadow-sm';
        tabTextBtn.className = 'flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all text-slate-600 hover:text-slate-900';
    } else {
        fileSec.classList.add('hidden');
        textSec.classList.remove('hidden');
        tabTextBtn.className = 'flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all bg-white text-slate-900 shadow-sm';
        tabFileBtn.className = 'flex-1 py-2.5 text-xs sm:text-sm font-bold rounded-lg flex items-center justify-center space-x-2 transition-all text-slate-600 hover:text-slate-900';
    }
}

// Dosya Islemleri (Drag Drop + File Input)
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const dropPrompt = document.getElementById('dropPrompt');
const fileSelectedBox = document.getElementById('fileSelectedBox');
const selectedFileName = document.getElementById('selectedFileName');
const selectedFileSize = document.getElementById('selectedFileSize');
const removeFileBtn = document.getElementById('removeFileBtn');
const fileSubmitBtn = document.getElementById('fileSubmitBtn');

dropZone.addEventListener('click', (e) => {
    if (e.target.closest('#removeFileBtn')) return;
    fileInput.click();
});

['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    }, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
    }, false);
});

dropZone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    const files = dt.files;
    if (files.length > 0) {
        fileInput.files = files;
        handleFileSelected(files[0]);
    }
});

fileInput.addEventListener('change', () => {
    if (fileInput.files.length > 0) {
        handleFileSelected(fileInput.files[0]);
    }
});

function handleFileSelected(file) {
    selectedFileName.textContent = file.name;
    selectedFileSize.textContent = formatBytes(file.size);
    dropPrompt.classList.add('hidden');
    fileSelectedBox.classList.remove('hidden');

    fileSubmitBtn.disabled = false;
    fileSubmitBtn.className = 'w-full py-4 px-6 rounded-xl bg-gradient-to-r from-brand-600 to-indigo-600 hover:from-brand-700 hover:to-indigo-700 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-pointer shadow-lg shadow-brand-500/25 active:scale-[0.98] transition-all';
}

removeFileBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    fileInput.value = '';
    dropPrompt.classList.remove('hidden');
    fileSelectedBox.classList.add('hidden');
    fileSubmitBtn.disabled = true;
    fileSubmitBtn.className = 'w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed shadow-none';
});

function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

// Dosya Gonderimi
document.getElementById('fileUploadForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!fileInput.files.length) return;

    const formData = new FormData(e.target);
    fileSubmitBtn.disabled = true;
    fileSubmitBtn.innerHTML = `
        <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span>Yükleniyor...</span>
    `;

    try {
        const res = await fetch('api.php?action=upload_file', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showSuccessModal(data.details);
            // Formu sifirla
            removeFileBtn.click();
        } else {
            showToast(data.message || 'Yükleme başarısız oldu.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    } finally {
        fileSubmitBtn.disabled = false;
        fileSubmitBtn.innerHTML = `
            <i data-lucide="upload" class="w-5 h-5"></i>
            <span>Dosyayı Yükle ve Tamamla</span>
        `;
        lucide.createIcons({ root: fileSubmitBtn });
    }
});

// Metin Odev Islemleri
const textContent = document.getElementById('textContent');
const charCount = document.getElementById('charCount');
const textSubmitBtn = document.getElementById('textSubmitBtn');

textContent.addEventListener('input', () => {
    const len = textContent.value.trim().length;
    charCount.textContent = `${len.toLocaleString('tr-TR')} karakter (Karakter Sınırı Yok)`;

    if (len > 0) {
        textSubmitBtn.disabled = false;
        textSubmitBtn.className = 'w-full py-4 px-6 rounded-xl bg-gradient-to-r from-brand-600 to-indigo-600 hover:from-brand-700 hover:to-indigo-700 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-pointer shadow-lg shadow-brand-500/25 active:scale-[0.98] transition-all';
    } else {
        textSubmitBtn.disabled = true;
        textSubmitBtn.className = 'w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed shadow-none';
    }
});

document.getElementById('textUploadForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (textContent.value.trim().length === 0) return;

    const formData = new FormData(e.target);
    textSubmitBtn.disabled = true;
    textSubmitBtn.innerHTML = `
        <svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span>PDF'e Dönüştürülüyor...</span>
    `;

    try {
        const res = await fetch('api.php?action=submit_text', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showSuccessModal(data.details);
            textContent.value = '';
            charCount.textContent = '0 karakter';
            textSubmitBtn.disabled = true;
            textSubmitBtn.className = 'w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed shadow-none';
        } else {
            showToast(data.message || 'Gönderim başarısız oldu.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    } finally {
        textSubmitBtn.disabled = false;
        textSubmitBtn.innerHTML = `
            <i data-lucide="file-up" class="w-5 h-5"></i>
            <span>Metni PDF Yap ve Gönder</span>
        `;
        lucide.createIcons({ root: textSubmitBtn });
    }
});

// Modal Goster
function showSuccessModal(details) {
    document.getElementById('modalStudent').textContent = `${details.no} - ${details.ogrenci}`;
    document.getElementById('modalClass').textContent = `${details.sinif} Sınıfı`;
    document.getElementById('modalFilename').textContent = details.dosya_adi;
    document.getElementById('modalFilesize').textContent = details.boyut;
    document.getElementById('modalType').textContent = details.tur;
    document.getElementById('modalDate').textContent = details.tarih;

    const modal = document.getElementById('successModal');
    modal.classList.remove('hidden');
    lucide.createIcons({ root: modal });
}

function closeSuccessModal() {
    document.getElementById('successModal').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
