    </main>

    <!-- Alt Bilgi (Footer) -->
    <footer class="mt-auto border-t border-slate-200/80 bg-white py-6 text-center text-xs text-slate-500">
        <div class="max-w-5xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p>© <?= date('Y') ?> <?= htmlspecialchars($config['okul_adi']) ?> — Tüm hakları saklıdır.</p>
            <div class="flex items-center space-x-4 text-slate-400">
                <span class="inline-flex items-center space-x-1">
                    <i data-lucide="shield" class="w-3.5 h-3.5 text-emerald-500"></i>
                    <span>Güvenli Ödev Teslim Sistemi</span>
                </span>
                <span>•</span>
                <span class="inline-flex items-center space-x-1">
                    <i data-lucide="smartphone" class="w-3.5 h-3.5 text-brand-500"></i>
                    <span>Mobil Uyumlu</span>
                </span>
            </div>
        </div>
    </footer>

    <!-- Lucide Ikonlarini Calistir -->
    <script>
        lucide.createIcons();

        // Evrensel Toast Bildirim Fonksiyonu
        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `pointer-events-auto flex items-center space-x-2 px-4 py-3 rounded-xl shadow-lg border text-sm font-medium transition-all duration-300 transform translate-y-2 opacity-0 max-w-sm`;
            
            let icon = 'info';
            if (type === 'success') {
                toast.classList.add('bg-emerald-50', 'text-emerald-900', 'border-emerald-200');
                icon = 'check-circle-2';
            } else if (type === 'error') {
                toast.classList.add('bg-rose-50', 'text-rose-900', 'border-rose-200');
                icon = 'alert-circle';
            } else {
                toast.classList.add('bg-white', 'text-slate-800', 'border-slate-200');
            }

            toast.innerHTML = `
                <i data-lucide="${icon}" class="w-5 h-5 flex-shrink-0 ${type === 'success' ? 'text-emerald-600' : type === 'error' ? 'text-rose-600' : 'text-brand-600'}"></i>
                <span class="flex-1">${message}</span>
            `;

            container.appendChild(toast);
            lucide.createIcons({ root: toast });

            // Animasyon baslat
            setTimeout(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            }, 10);

            // 4 saniye sonra kaldir
            setTimeout(() => {
                toast.classList.add('opacity-0', 'scale-95');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }
    </script>
</body>
</html>
