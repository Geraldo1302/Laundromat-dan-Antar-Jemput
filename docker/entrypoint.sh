#!/bin/sh
set -e
cd /var/www/html

# Siapkan SQLite bila dipakai.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite && chown www-data:www-data database/database.sqlite
fi

php artisan package:discover --ansi >/dev/null 2>&1 || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
