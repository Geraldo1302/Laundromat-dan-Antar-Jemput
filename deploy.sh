#!/usr/bin/env bash
# MODUL VII — Skrip deploy untuk VPS (Ubuntu + Nginx + PHP-FPM 8.4).
# Pemakaian di server:  cd /var/www/washgo && bash deploy.sh
set -euo pipefail

BRANCH="${BRANCH:-main}"
PHP="${PHP_BIN:-php}"

echo "==> Masuk mode maintenance"
$PHP artisan down --retry=30 || true
trap '$PHP artisan up' EXIT        # selalu hidupkan lagi walau ada langkah yang gagal

echo "==> Ambil kode terbaru ($BRANCH)"
git fetch --all --prune
git reset --hard "origin/$BRANCH"

echo "==> Install dependensi PHP (production)"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "==> Build aset frontend"
npm ci --ignore-scripts
npm run build

echo "==> Migrasi database"
$PHP artisan migrate --force

echo "==> Optimasi cache"
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan event:cache

echo "==> Reload PHP-FPM"
sudo systemctl reload php8.4-fpm || true

echo "==> Selesai."
