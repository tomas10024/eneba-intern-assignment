# Shared base: PHP with a built-in web server (FrankenPHP) and the extensions Laravel needs.
FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions pdo_pgsql intl opcache pcntl bcmath zip \
    # The server never binds a port below 1024, and some hosts refuse binaries with extra capabilities.
    && setcap -r /usr/local/bin/frankenphp
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

# Local development: the source folder is mounted over /app by Docker Compose.
FROM base AS dev
ENV SERVER_NAME=:8000
# Coverage reports for the tests (decision 137). Only in development, never in production.
RUN install-php-extensions pcov
COPY docker/dev-entrypoint.sh /usr/local/bin/dev-entrypoint
RUN chmod +x /usr/local/bin/dev-entrypoint
ENTRYPOINT ["dev-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# Production image for Render.
FROM base AS production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
COPY docker/production-entrypoint.sh /usr/local/bin/production-entrypoint
RUN composer dump-autoload --no-dev --optimize \
    && chmod +x /usr/local/bin/production-entrypoint \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
    && chown -R www-data:www-data storage bootstrap/cache /data /config
USER www-data
ENTRYPOINT ["production-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
