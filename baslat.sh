#!/bin/bash
# Odev Yukleme Sistemi - Yerel Baslatici Betigi

PORT=8080
ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "=================================================="
echo "📚 Ödev Yükleme ve Teslim Portalı"
echo "Yerel Sunucu Başlatılıyor: http://localhost:$PORT"
echo "=================================================="

# Tarayicida otomatik ac
(sleep 1 && open "http://localhost:$PORT") &

# PHP Sunucusunu calistir
if [ -x "/opt/homebrew/bin/frankenphp" ]; then
    /opt/homebrew/bin/frankenphp php-server --listen 127.0.0.1:$PORT --root "$ROOT_DIR"
elif command -v php >/dev/null 2>&1; then
    php -S 127.0.0.1:$PORT -t "$ROOT_DIR"
else
    echo "Hata: PHP veya FrankenPHP bulunamadı."
fi
