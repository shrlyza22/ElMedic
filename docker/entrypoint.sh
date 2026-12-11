#!/usr/bin/env bash
set -e

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ -f .env ] && grep -qE '^APP_KEY=$' .env; then
    php artisan key:generate --ansi
fi

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache bootstrap/cache

if [ ! -L public/storage ] && [ ! -d public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

php artisan migrate --force --no-interaction

# Seed data awal hanya kalau tabel users masih kosong (data yang sudah ada tidak disentuh)
if [ "$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tail -n 1)" = "0" ]; then
    echo "Database kosong, menjalankan seeder..."
    php artisan db:seed --force --no-interaction
fi

# Lengkapi sesi praktik 7 hari ke depan dari pola jadwal mingguan (sesi yang sudah ada dilewati)
php artisan jadwal:buat-sesi || true

exec "$@"
