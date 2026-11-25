#!/bin/bash
set -e

cd /var/www/html

# Install PHP dependencies on first start (vendor/ lives in the bind-mounted folder)
if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] Installing composer dependencies..."
    composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
    echo "[entrypoint] ERROR: laravel-app/.env is missing. Copy .env.example to .env first." >&2
    exit 1
fi

# Generate APP_KEY only if it is empty
if ! grep -qE '^APP_KEY=.+' .env; then
    php artisan key:generate --force
fi

# Wait for MySQL (compose healthcheck already gates startup, this covers restarts)
for i in $(seq 1 30); do
    if mysqladmin ping -h"${DB_HOST:-mysql-service}" -P"${DB_PORT:-3306}" --silent >/dev/null 2>&1; then
        break
    fi
    echo "[entrypoint] Waiting for database... ($i)"
    sleep 2
done

php artisan migrate --force

# Create the initial administrator from ADMIN_* env values (idempotent, never overwrites)
php artisan app:create-admin --from-env

php artisan config:clear >/dev/null

# PHP built-in server with Laravel's router script. ("php artisan serve" is NOT used because it
# strips non-whitelisted env vars such as DB_PASSWORD from the server process.)
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
echo "[entrypoint] Serving on http://0.0.0.0:8000 with ${PHP_CLI_SERVER_WORKERS} workers"
# The router script resolves index.php from the current directory, so serve from public/
cd /var/www/html/public
exec php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
