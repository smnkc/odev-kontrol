<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'Ödev Yükleme Portalı - Öğrenci Doğrulama';
$error = $_GET['error'] ?? '';

include __DIR__ . '/includes/header.php';
?>

<div class="max-w-lg mx-auto px-4 sm:px-6">
    <!-- Bilgilendirme Karti / Baslik -->
    <div class="text-center mb-6 sm:mb-8">
        <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 border border-brand-200/60 mb-3 shadow-xs">
            <span class="w-1.5 h-1.5 rounded-full bg-brand-600 animate-pulse"></span>
            <span>2026-2027 Eğitim Öğretim Yılı</span>
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Ödevini Yükle</h1>
        <p class="mt-2 text-sm text-slate-600">Ödev teslimine başlamak için okul numaranızı giriniz.</p>
    </div>

    <!-- Ana Secim Karti -->
    <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/50 border border-slate-200/80 p-6 sm:p-8 relative overflow-hidden">
        <!-- Ust Bilgi Alani -->
        <div class="flex items-center space-x-3 mb-6 pb-5 border-b border-slate-100">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-600 to-indigo-600 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-brand-500/25 flex-shrink-0">
                <i data-lucide="user" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Öğrenci Doğrulama</h2>
                <p class="text-xs text-slate-500">Okul numaranızı girin, sistem sınıfınızı otomatik bulsun</p>
            </div>
        </div>

        <form id="studentVerifyForm" class="space-y-5">
            <!-- Okul Numarasi Alani -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label for="studentNoInput" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        Okul Numaranız <span class="text-rose-500">*</span>
                    </label>
                    <span class="text-[11px] font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded border border-brand-100">
                        Otomatik Tespit
                    </span>
                </div>
                
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="hash" class="w-5 h-5"></i>
                    </div>
                    
                    <input type="text" id="studentNoInput" name="no" required autofocus autocomplete="off" inputmode="numeric"
                        placeholder="Numaranızı yazıp Enter'a basın"
                        class="w-full pl-11 pr-11 py-3.5 text-base sm:text-lg bg-slate-50 border-2 border-slate-200 focus:border-brand-500 rounded-xl font-bold text-slate-900 placeholder:font-normal placeholder:text-slate-400 placeholder:text-sm sm:placeholder:text-base focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 transition-all shadow-xs">

                    <!-- Dogrulama Durum Ikonu (Sag taraf) -->
                    <div id="verifyIconContainer" class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                        <i id="defaultSearchIcon" data-lucide="search" class="w-5 h-5"></i>
                        <svg id="loadingSpinner" class="hidden animate-spin w-5 h-5 text-brand-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <i id="successCheckIcon" data-lucide="check-circle-2" class="hidden w-5 h-5 text-emerald-600"></i>
                        <i id="errorCrossIcon" data-lucide="alert-circle" class="hidden w-5 h-5 text-rose-500"></i>
                    </div>
                </div>
            </div>

            <!-- Dogrulanan Ogrenci Bilgi Karti (Basarili Eslestiginde Gorunur) -->
            <div id="verifiedCard" class="hidden p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 animate-in fade-in slide-in-from-top-1 duration-150">
                <div class="flex items-start space-x-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white font-bold flex items-center justify-center flex-shrink-0 shadow-md shadow-emerald-600/25">
                        <i data-lucide="user-check" class="w-5 h-5"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center space-x-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700 bg-emerald-100/90 px-2 py-0.5 rounded">
                                Öğrenci Doğrulandı
                            </span>
                            <span class="text-xs font-bold text-emerald-800 bg-white px-2 py-0.5 rounded border border-emerald-200" id="verifiedSinifBadge">
                                10-A (Fen) Sınıfı
                            </span>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 truncate mt-1.5" id="verifiedStudentName">
                            Öğrenci Adı Soyadı
                        </h3>
                        <p class="text-xs text-emerald-900/90 font-medium mt-1">
                            Okul No: <strong id="verifiedStudentNo" class="font-bold text-slate-900">000</strong>
                            <span class="mx-1.5 text-emerald-400">•</span>
                            <span id="verifiedProgramText" class="text-emerald-800 font-semibold">Fen ve Sosyal Bilimler</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Hata Karti (Bulunamadi / Pasif Sinif) -->
            <div id="errorCard" class="hidden p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-950 animate-in fade-in slide-in-from-top-1 duration-150">
                <div class="flex items-start space-x-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div class="flex-1 text-xs">
                        <h4 class="font-bold text-rose-900 text-sm" id="errorMessageTitle">Öğrenci bulunamadı.</h4>
                        <p class="text-rose-700 mt-1 leading-relaxed" id="errorMessageText">
                            Girdiğiniz numaraya ait bir kayıt bulunamadı veya sınıfınız henüz ödev kabulüne açılmamış (pasif durumda) olabilir.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Ilerleme Butonu -->
            <div class="pt-2">
                <button type="submit" id="submitBtn" disabled
                    class="w-full py-4 px-6 rounded-xl bg-slate-300 text-white font-bold text-base flex items-center justify-center space-x-2 transition-all duration-200 cursor-not-allowed shadow-none">
                    <span>Ödev Yüklemeye Geç</span>
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Guvenlik / Bilgilendirme Kutusu -->
    <div class="mt-6 p-4 rounded-xl bg-brand-50/60 border border-brand-100 flex items-start space-x-3 text-xs text-brand-900">
        <i data-lucide="info" class="w-4 h-4 text-brand-600 flex-shrink-0 mt-0.5"></i>
        <div class="space-y-1">
            <p class="font-semibold text-brand-800">Önemli Bilgilendirme:</p>
            <p class="text-brand-700/90 leading-relaxed">
                Ödevinizi PDF, Word, Excel veya resim formatında yükleyebilir; ya da doğrudan metin olarak yapıştırabilirsiniz. Sistem ödevinizi otomatik olarak sınıf klasörünüze numaranız ve adınızla arşivleyecektir.
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const studentVerifyForm = document.getElementById('studentVerifyForm');
    const studentNoInput = document.getElementById('studentNoInput');
    const submitBtn = document.getElementById('submitBtn');

    // Durum elemanlari
    const verifiedCard = document.getElementById('verifiedCard');
    const verifiedStudentName = document.getElementById('verifiedStudentName');
    const verifiedSinifBadge = document.getElementById('verifiedSinifBadge');
    const verifiedStudentNo = document.getElementById('verifiedStudentNo');
    const verifiedProgramText = document.getElementById('verifiedProgramText');

    const errorCard = document.getElementById('errorCard');
    const errorMessageTitle = document.getElementById('errorMessageTitle');
    const errorMessageText = document.getElementById('errorMessageText');

    const defaultSearchIcon = document.getElementById('defaultSearchIcon');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const successCheckIcon = document.getElementById('successCheckIcon');
    const errorCrossIcon = document.getElementById('errorCrossIcon');

    let isVerified = false;
    let verifiedStudentData = null;
    let debounceTimer = null;
    let currentAbortController = null;

    // URL'de error=not_found parametresi varsa
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('error') === 'not_found') {
        showToast('Öğrenci bulunamadı veya sınıfınız aktif değil.', 'error');
        showError('Öğrenci bulunamadı.', 'Girdiğiniz numaraya ait öğrenci bulunamadı veya sınıfınız şu an pasif durumda.');
    }

    function setIconState(state) {
        defaultSearchIcon.classList.add('hidden');
        loadingSpinner.classList.add('hidden');
        successCheckIcon.classList.add('hidden');
        errorCrossIcon.classList.add('hidden');

        if (state === 'loading') {
            loadingSpinner.classList.remove('hidden');
        } else if (state === 'success') {
            successCheckIcon.classList.remove('hidden');
        } else if (state === 'error') {
            errorCrossIcon.classList.remove('hidden');
        } else {
            defaultSearchIcon.classList.remove('hidden');
        }
    }

    function setSubmitState(enabled, loading = false) {
        if (loading) {
            submitBtn.disabled = true;
            submitBtn.className = 'w-full py-4 px-6 rounded-xl bg-brand-700 text-white font-bold text-base flex items-center justify-center space-x-2 cursor-wait shadow-md';
            submitBtn.innerHTML = `
                <svg class="animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Kontrol Ediliyor...</span>
            `;
        } else if (enabled) {
            submitBtn.disabled = false;
            submitBtn.className = 'w-full py-4 px-6 rounded-xl bg-gradient-to-r from-brand-600 to-indigo-600 hover:from-brand-700 hover:to-indigo-700 text-white font-bold text-base flex items-center justify-center space-x-2 transition-all duration-200 cursor-pointer shadow-lg shadow-brand-500/25 active:scale-[0.98]';
            submitBtn.innerHTML = `
                <span>Ödev Yüklemeye Geç</span>
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            `;
            if (window.lucide) lucide.createIcons({ root: submitBtn });
        } else {
            submitBtn.disabled = true;
            submitBtn.className = 'w-full py-4 px-6 rounded-xl bg-slate-200 text-slate-400 font-bold text-base flex items-center justify-center space-x-2 cursor-not-allowed shadow-none';
            submitBtn.innerHTML = `
                <span>Ödev Yüklemeye Geç</span>
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            `;
            if (window.lucide) lucide.createIcons({ root: submitBtn });
        }
    }

    function showSuccess(student) {
        isVerified = true;
        verifiedStudentData = student;

        verifiedStudentName.textContent = student.ad_soyad;
        verifiedSinifBadge.textContent = student.sinif + ' Sınıfı';
        verifiedStudentNo.textContent = student.no;
        verifiedProgramText.textContent = student.program || 'Genel Program';

        verifiedCard.classList.remove('hidden');
        errorCard.classList.add('hidden');
        setIconState('success');

        if (window.lucide) {
            lucide.createIcons({ root: verifiedCard });
        }
    }

    function showError(title = 'Öğrenci bulunamadı.', text = 'Girdiğiniz numaraya ait bir kayıt bulunamadı veya sınıfınız henüz ödev kabulüne açılmamış (pasif durumda) olabilir.') {
        isVerified = false;
        verifiedStudentData = null;

        errorMessageTitle.textContent = title;
        errorMessageText.textContent = text;

        errorCard.classList.remove('hidden');
        verifiedCard.classList.add('hidden');
        setIconState('error');
        setSubmitState(studentNoInput.value.trim().length > 0, false);

        if (window.lucide) {
            lucide.createIcons({ root: errorCard });
        }
    }

    function resetState() {
        isVerified = false;
        verifiedStudentData = null;
        verifiedCard.classList.add('hidden');
        errorCard.classList.add('hidden');
        setIconState('default');
    }

    async function handleVerifyAndSubmit() {
        const no = studentNoInput.value.trim();

        if (!no) {
            resetState();
            setSubmitState(false);
            studentNoInput.focus();
            return;
        }

        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();

        setIconState('loading');
        setSubmitState(false, true); // Butonu "Kontrol Ediliyor..." yap

        try {
            const url = `api.php?action=verify_student&no=${encodeURIComponent(no)}`;
            const res = await fetch(url, { signal: currentAbortController.signal });
            const data = await res.json();

            if (data.success && data.student) {
                showSuccess(data.student);
                // Basarili ise dogrudan odev yukleme sayfasina yonlendir
                proceedToUpload(data.student);
            } else {
                showError('Öğrenci bulunamadı.', data.message || 'Öğrenci bulunamadı.');
                showToast(data.message || 'Öğrenci bulunamadı.', 'error');
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            console.error('Doğrulama hatası:', err);
            showError('Bağlantı hatası.', 'Sunucuya bağlanırken bir sorun oluştu.');
            showToast('Bağlantı hatası oluştu.', 'error');
        }
    }

    function proceedToUpload(student) {
        if (!student && !verifiedStudentData) return;
        const s = student || verifiedStudentData;

        window.location.href = `yukle.php?sinif=${encodeURIComponent(s.sinif)}&no=${encodeURIComponent(s.no)}`;
    }

    // Kullanici yazarken otomatik arama YAPMA; sadece hata/onay kartlarini temizle ve butonu aktiflestir
    studentNoInput.addEventListener('input', () => {
        resetState();
        const val = studentNoInput.value.trim();
        setSubmitState(val.length > 0, false);
    });

    // ENTER tusuna basildiginda dogrula ve gec
    studentNoInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            handleVerifyAndSubmit();
        }
    });

    // Form / Buton submit edildiginde dogrula ve gec
    studentVerifyForm.addEventListener('submit', (e) => {
        e.preventDefault();
        handleVerifyAndSubmit();
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
