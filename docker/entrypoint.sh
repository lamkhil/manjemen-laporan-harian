#!/bin/sh
set -e
cd /var/www/html

# APP_KEY: kalau tidak diberikan lewat env, generate sekali dan simpan
# di volume storage supaya tetap sama setelah container dibuat ulang.
if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/.app_key
    if [ ! -f "$KEY_FILE" ]; then
        php artisan key:generate --show > "$KEY_FILE"
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# Pastikan struktur & permission storage benar (volume bisa kosong saat pertama)
mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

# Tunggu database siap, lalu migrasi + seed (seeder idempoten — aman diulang)
tries=0
until php artisan migrate --force --seed; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "Database tidak siap setelah 30 percobaan, menyerah." >&2
        exit 1
    fi
    echo "Menunggu database... (percobaan $tries)"
    sleep 2
done

php artisan storage:link || true
php artisan optimize

exec "$@"
