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

exec "$@"
