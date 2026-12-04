#!/bin/sh
set -e

# Render tells the container which port to use.
export SERVER_NAME=":${PORT:-10000}"

php artisan config:cache
php artisan route:cache
# Migrations use the direct database address, not the pooled one.
php artisan migrate --force --database=pgsql_direct
# Fills an empty store once. Afterwards it is one quick query and adds nothing (decision B5).
php artisan db:seed --force --database=pgsql_direct

exec "$@"
