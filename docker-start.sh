#!/bin/sh
set -e

PORT="${PORT:-10000}"

sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

php artisan config:clear

echo "Running database migrations..."
php artisan migrate --force

if [ "${RUN_SEED:-false}" = "true" ]; then
    echo "Running database seeders..."
    php artisan db:seed --force
fi

php artisan storage:link >/dev/null 2>&1 || true

php artisan config:cache

echo "Starting Apache on port ${PORT}..."

exec apache2-foreground