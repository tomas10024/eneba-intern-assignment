#!/bin/sh
set -e

[ -f .env ] || cp .env.example .env
composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --ansi
for secret in GAME_KEY_SECRET SIMULATED_PAYMENT_SECRET; do
    grep -q "^$secret=base64:" .env || {
        sed -i "/^$secret=/d" .env
        php -r 'echo "\n$argv[1]=base64:".base64_encode(random_bytes(32))."\n";' "$secret" >> .env
    }
done
php artisan migrate --force

exec "$@"
