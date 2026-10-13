<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';

$pageTitle = 'Ayarlar & Sistem Sıfırlama - Öğretmen Paneli';
$config = JsonDB::getConfig();
$currentAdmin = $_SESSION['admin_user'] ?? 'admin';

include __DIR__ . '/navbar.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-8">
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Ayarlar & Sistem Yönetimi</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Yönetici hesap bilgileri, şifre değiştirme ve sistem sıfırlama işlemleri</p>
    </div>

    <div class="space-y-8">
        <!-- 1. YONETICI HESAP & SIFRE DEGISTIRME -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-slate-100">
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <i data-lucide="key-round" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Yönetici Bilgileri & Şifre Değiştir</h2>
                    <p class="text-xs text-slate-500">Panel giriş kullanıcı adınızı ve şifrenizi güncelleyin</p>
                </div>
            </div>

            <form id="profileForm" class="space-y-4 max-w-lg">
                <div>
                    <label for="new_username" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kullanıcı Adı <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="new_username" name="new_username" required
                        value="<?= htmlspecialchars($currentAdmin) ?>"
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <label for="current_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Mevcut Şifreniz <span class="text-rose-500">* (Doğrulama için gereklidir)</span>
                    </label>
                    <input type="password" id="current_password" name="current_password" required
                        placeholder="••••••••"
                        class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Yeni Şifre (İsteğe bağlı)
                        </label>
                        <input type="password" id="new_password" name="new_password"
                            placeholder="Değiştirmeyecekseniz boş bırakın"
                            class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <div>
                        <label for="new_password_confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Yeni Şifre Tekrar
                        </label>
                        <input type="password" id="new_password_confirm" name="new_password_confirm"
                            placeholder="••••••••"
                            class="w-full px-4 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" id="saveProfileBtn"
                        class="py-3 px-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-md shadow-brand-500/20 transition-all flex items-center space-x-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Değişiklikleri Kaydet</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- 2. E-POSTA BİLDİRİM DURUMU & TEST -->
        <?php
        require_once dirname(__DIR__) . '/includes/mailer.php';
        $mailConfigured = is_mail_configured();
        $mailTo = get_mail_config('MAIL_TO_ADDRESS', 'Yapılandırılmamış');
        $mailHost = get_mail_config('SMTP_HOST', 'Tanımsız');
        $mailPort = get_mail_config('SMTP_PORT', 465);
        $mailUser = get_mail_config('SMTP_USERNAME', '-');
        ?>
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="mail-check" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">E-Posta Bildirim Sistemi (SMTP)</h2>
                        <p class="text-xs text-slate-500">Öğrenciler ödev yüklediğinde anlık e-posta bildirimi gönderilir</p>
                    </div>
                </div>
                <div>
                    <?php if ($mailConfigured): ?>
                        <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Aktif</span>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                            <span>Pasif (.env gerekli)</span>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs mb-6">
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/70">
                    <span class="text-slate-500 font-semibold block mb-1">Bildirim Alıcısı:</span>
                    <strong class="text-slate-900 text-sm font-mono"><?= htmlspecialchars($mailTo) ?></strong>
                </div>
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/70">
                    <span class="text-slate-500 font-semibold block mb-1">SMTP Gönderici:</span>
                    <strong class="text-slate-900 text-sm font-mono"><?= htmlspecialchars($mailUser) ?></strong>
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <p class="text-xs text-slate-500">
                    Ayarları değiştirmek için sunucunuzdaki <strong>.env</strong> dosyasını düzenleyebilirsiniz.
                </p>
                <button type="button" id="testMailBtn" onclick="sendTestMail()"
                    class="py-2.5 px-5 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-600 font-bold text-xs border border-slate-200 hover:border-indigo-200 transition-all flex items-center space-x-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Test E-Postası Gönder</span>
                </button>
            </div>
        </div>

        <!-- 3. TEHLİKELİ BÖLGE: SİSTEMİ SIFIRLAMA -->
        <div id="danger" class="bg-rose-50/50 rounded-3xl border border-rose-200 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center space-x-3 mb-4 pb-4 border-b border-rose-200/80">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-octagon" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-rose-950">Tehlikeli Bölge: Sistemi Sıfırla</h2>
                    <p class="text-xs text-rose-700">Tüm teslim edilen ödevleri ve hareket kayıtlarını temizleme alanı</p>
                </div>
            </div>

            <div class="space-y-4 max-w-xl">
                <p class="text-xs text-rose-900 leading-relaxed">
                    Dönem sonunda veya yeni bir ödev vermeden önce sistemdeki tüm öğrenci ödev dosyalarını ve yükleme kayıtlarını tek seferde sıfırlayabilirsiniz. 
                    <strong>Kayıtlı öğrenci listesi korunacaktır.</strong>
                </p>

                <div class="p-3.5 bg-white/80 rounded-2xl border border-rose-200 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-bold text-slate-900">Tüm Yüklenen Ödevleri Sıfırla</p>
                        <p class="text-[11px] text-slate-500">Tüm sınıf klasörlerindeki ödev dosyaları ve hareket logları kalıcı olarak silinir.</p>
                    </div>
                    <button type="button" onclick="openResetModal()"
                        class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition-colors whitespace-nowrap">
                        Sistemi Sıfırla
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SISTEM SIFIRLAMA ONAY MODALI -->
<div id="resetModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl text-center animate-in fade-in zoom-in-95 duration-200">
        <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4">
            <i data-lucide="alert-triangle" class="w-8 h-8"></i>
        </div>

        <h3 class="text-lg font-black text-slate-900">Sistemi Sıfırlamak İstediğinize Emin Misiniz?</h3>
        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
            Bu işlem, sınıflar klasöründeki tüm öğrenci ödevlerini ve teslim geçmişini <strong>geri alınamaz biçimde kalıcı olarak silecektir</strong>.
        </p>

        <form id="resetForm" class="mt-6 text-left space-y-3">
            <div>
                <label for="resetPassword" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                    Onay İçin Yönetici Şifreniz:
                </label>
                <input type="password" id="resetPassword" name="admin_password" required
                    placeholder="Yönetici şifrenizi giriniz"
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-300 rounded-xl text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>

            <div class="pt-3 flex gap-2">
                <button type="button" onclick="closeResetModal()"
                    class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    Vazgeç
                </button>
                <button type="submit" id="confirmResetBtn"
                    class="flex-1 py-3 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/30 transition-all">
                    Evet, Tümünü Sıfırla
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Profil Guncelleme
document.getElementById('profileForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('api.php?action=update_profile', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('current_password').value = '';
            document.getElementById('new_password').value = '';
            document.getElementById('new_password_confirm').value = '';
        } else {
            showToast(data.message || 'Güncelleme başarısız.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    }
});

// Sistem Sifirlama Modal
const resetModal = document.getElementById('resetModal');
function openResetModal() {
    document.getElementById('resetPassword').value = '';
    resetModal.classList.remove('hidden');
    lucide.createIcons({ root: resetModal });
}
function closeResetModal() {
    resetModal.classList.add('hidden');
}

document.getElementById('resetForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    try {
        const res = await fetch('api.php?action=reset_system', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            closeResetModal();
            showToast(data.message, 'success');
            setTimeout(() => window.location.href = 'index.php', 1200);
        } else {
            showToast(data.message || 'Sıfırlama başarısız oldu.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    }
});
// Test E-Postasi Gonderme
async function sendTestMail() {
    const btn = document.getElementById('testMailBtn');
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-slate-700 inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg><span>Gönderiliyor...</span>`;

    try {
        const res = await fetch('api.php?action=test_mail', { method: 'POST' });
        const data = await res.json();

        if (data.success) {
            showToast(data.message, 'success');
        } else {
            showToast(data.message || 'E-posta gönderilemedi.', 'error');
        }
    } catch (err) {
        showToast('Bağlantı hatası oluştu.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
        if (window.lucide) lucide.createIcons({ root: btn });
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
