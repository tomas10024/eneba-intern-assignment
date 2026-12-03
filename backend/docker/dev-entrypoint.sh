#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --ansi
php artisan migrate --force

exec "$@"
