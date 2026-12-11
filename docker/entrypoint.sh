#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY belum diisi. Buat dengan: php artisan key:generate --show" >&2
    exit 1
fi

# Perbarui yt-dlp setiap container dinyalakan, karena platform sering berubah.
yt-dlp -U >/dev/null 2>&1 || echo "Gagal memperbarui yt-dlp, memakai versi yang ada." >&2

chown -R www-data:www-data storage bootstrap/cache
su -s /bin/sh www-data -c "php artisan config:cache && php artisan route:cache && php artisan view:cache"

# Pembersihan file sementara (klipo:cleanup) berjalan di latar belakang.
su -s /bin/sh www-data -c "php artisan schedule:work" >/dev/null 2>&1 &

exec "$@"
