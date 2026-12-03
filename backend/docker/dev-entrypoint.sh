#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --ansi
grep -q '^GAME_KEY_SECRET=base64:' .env || {
    sed -i '/^GAME_KEY_SECRET=/d' .env
    php -r 'echo "\nGAME_KEY_SECRET=base64:".base64_encode(random_bytes(32))."\n";' >> .env
}
php artisan migrate --force

exec "$@"
