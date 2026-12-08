#!/bin/sh
set -eu
: "${APP_KEY:?Set a new Laravel APP_KEY}"
: "${APP_URL:?Set public HTTPS URL}"
: "${DB_HOST:?Set hosted MySQL host}"
: "${DB_DATABASE:?Set hosted database}"
: "${DB_USERNAME:?Set hosted user}"
: "${DB_PASSWORD:?Set hosted password}"
: "${MYSQL_CA_PEM:?Set hosted MySQL CA certificate}"
printf '%s\n' "$MYSQL_CA_PEM" > /tmp/sneakershop-mysql-ca.pem
chmod 0644 /tmp/sneakershop-mysql-ca.pem
export MYSQL_ATTR_SSL_CA=/tmp/sneakershop-mysql-ca.pem
php artisan migrate --force --no-interaction
if [ "${SEED_PUBLIC_CATALOG:-0}" = "1" ]; then
  php artisan db:seed --class=PublicCatalogSeeder --force --no-interaction
fi
php artisan storage:link --no-interaction
exec apache2-foreground
