#!/usr/bin/env bash
# Update Hynet ke versi terbaru dari GitHub. Jalankan sebagai root: bash /var/www/hynet/deploy/update.sh
set -euo pipefail
APP_DIR=/var/www/hynet
APP_USER=hynet
cd $APP_DIR
sudo -H -u $APP_USER php artisan down --retry=30 || true
sudo -H -u $APP_USER git pull --ff-only
sudo -H -u $APP_USER composer install --no-dev --optimize-autoloader --no-interaction
sudo -H -u $APP_USER bash -c "npm ci --no-audit --no-fund && npm run build"
sudo -H -u $APP_USER php artisan filament:assets
sudo -H -u $APP_USER php artisan migrate --force
sudo -H -u $APP_USER php artisan optimize
sudo -H -u $APP_USER php artisan filament:optimize || true
systemctl restart hynet-queue.service php8.4-fpm
sudo -H -u $APP_USER php artisan up
echo "Update selesai: $(git log -1 --format='%h %s')"
