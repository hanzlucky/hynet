#!/usr/bin/env bash
# =====================================================================
# Hynet: instalasi pertama di CT Debian 13 (unprivileged LXC)
# Jalankan sebagai root di dalam CT:
#   bash deploy/install.sh
# Script ini idempotent untuk paket & konfigurasi; aman dijalankan ulang.
# =====================================================================
set -euo pipefail

APP_DIR=/var/www/hynet
APP_USER=hynet
DB_NAME=hynet
DB_USER=hynet
DOMAIN=${DOMAIN:-hynet.my.id}
PHP_V=8.4

log() { echo -e "\n\033[1;34m==> $*\033[0m"; }

[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root"; exit 1; }
grep -q 'VERSION_CODENAME=trixie' /etc/os-release || echo "PERINGATAN: script ini disiapkan untuk Debian 13 (trixie)."

log "Update sistem & pasang paket"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get upgrade -y
apt-get install -y --no-install-recommends \
  ca-certificates curl git unzip openssl nginx postgresql redis-server \
  php${PHP_V}-fpm php${PHP_V}-cli php${PHP_V}-pgsql php${PHP_V}-mbstring php${PHP_V}-xml \
  php${PHP_V}-curl php${PHP_V}-zip php${PHP_V}-intl php${PHP_V}-bcmath php${PHP_V}-gd php${PHP_V}-redis \
  nodejs npm unattended-upgrades

log "Aktifkan update keamanan otomatis"
dpkg-reconfigure -f noninteractive unattended-upgrades || true

if ! command -v composer >/dev/null; then
  log "Pasang Composer"
  EXPECTED=$(curl -fsSL https://composer.github.io/installer.sig)
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  ACTUAL=$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")
  [[ "$EXPECTED" == "$ACTUAL" ]] || { echo "Checksum Composer tidak cocok"; exit 1; }
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
  rm /tmp/composer-setup.php
fi

log "User aplikasi"
id -u $APP_USER >/dev/null 2>&1 || useradd --system --create-home --home-dir /home/$APP_USER --shell /bin/bash $APP_USER
usermod -aG $APP_USER www-data

log "Database PostgreSQL"
if ! sudo -u postgres psql -tAc "SELECT 1 FROM pg_roles WHERE rolname='$DB_USER'" | grep -q 1; then
  DB_PASS=$(openssl rand -hex 24)
  sudo -u postgres psql -c "CREATE ROLE $DB_USER LOGIN PASSWORD '$DB_PASS';"
  sudo -u postgres psql -c "CREATE DATABASE $DB_NAME OWNER $DB_USER;"
  echo "$DB_PASS" > /root/.hynet-db-pass && chmod 600 /root/.hynet-db-pass
fi
DB_PASS=$(cat /root/.hynet-db-pass)

log "Redis hanya di localhost"
sed -i 's/^#\?\s*bind .*/bind 127.0.0.1 ::1/' /etc/redis/redis.conf
systemctl restart redis-server

log "Source code"
if [[ ! -d $APP_DIR/.git ]]; then
  echo "Folder $APP_DIR belum berisi repo. Clone dulu (lihat DEPLOY.md langkah 4), lalu jalankan ulang script ini."
  exit 1
fi
chown -R $APP_USER:$APP_USER $APP_DIR
git config --global --add safe.directory $APP_DIR

log "File .env"
if [[ ! -f $APP_DIR/.env ]]; then
  cp $APP_DIR/deploy/env.production.example $APP_DIR/.env
  sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$DB_PASS|" $APP_DIR/.env
  sed -i "s|^APP_URL=.*|APP_URL=https://$DOMAIN|" $APP_DIR/.env
  chown $APP_USER:$APP_USER $APP_DIR/.env
fi
chmod 640 $APP_DIR/.env

log "Build aplikasi"
sudo -H -u $APP_USER bash -c "cd $APP_DIR && composer install --no-dev --optimize-autoloader --no-interaction"
grep -q '^APP_KEY=base64' $APP_DIR/.env || sudo -H -u $APP_USER php $APP_DIR/artisan key:generate --force
sudo -H -u $APP_USER bash -c "cd $APP_DIR && npm ci --no-audit --no-fund && npm run build"
sudo -H -u $APP_USER php $APP_DIR/artisan migrate --force
sudo -H -u $APP_USER php $APP_DIR/artisan db:seed --force
sudo -H -u $APP_USER php $APP_DIR/artisan filament:assets
sudo -H -u $APP_USER php $APP_DIR/artisan storage:link || true
sudo -H -u $APP_USER php $APP_DIR/artisan optimize
sudo -H -u $APP_USER php $APP_DIR/artisan filament:optimize || true
chmod -R ug+rwX $APP_DIR/storage $APP_DIR/bootstrap/cache

log "PHP-FPM pool"
cat > /etc/php/$PHP_V/fpm/pool.d/hynet.conf <<CONF
[hynet]
user = $APP_USER
group = $APP_USER
listen = /run/php/hynet.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 12
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
php_admin_value[expose_php] = Off
php_admin_value[upload_max_filesize] = 8M
php_admin_value[post_max_size] = 8M
CONF
rm -f /etc/php/$PHP_V/fpm/pool.d/www.conf
systemctl restart php$PHP_V-fpm

log "Sertifikat TLS origin"
mkdir -p /etc/ssl/hynet && chmod 700 /etc/ssl/hynet
if [[ ! -f /etc/ssl/hynet/origin.pem ]]; then
  # Sementara self-signed. Ganti dengan Cloudflare Origin Certificate (DEPLOY.md langkah 7).
  openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj "/CN=$DOMAIN" \
    -keyout /etc/ssl/hynet/origin.key -out /etc/ssl/hynet/origin.pem
  chmod 600 /etc/ssl/hynet/origin.key
fi

log "Daftar IP Cloudflare untuk real_ip"
CF_CONF=/etc/nginx/conf.d/cloudflare-realip.conf
{
  echo "# Diperbarui otomatis oleh deploy/install.sh"
  for ip in $(curl -fsSL https://www.cloudflare.com/ips-v4 || true) $(curl -fsSL https://www.cloudflare.com/ips-v6 || true); do echo "set_real_ip_from $ip;"; done
  echo "real_ip_header CF-Connecting-IP;"
} > $CF_CONF
grep -q set_real_ip_from $CF_CONF || cp $APP_DIR/deploy/cloudflare-realip.conf $CF_CONF

log "Nginx"
sed "s|__DOMAIN__|$DOMAIN|g; s|__APP_DIR__|$APP_DIR|g" $APP_DIR/deploy/nginx-hynet.conf > /etc/nginx/sites-available/hynet
ln -sf /etc/nginx/sites-available/hynet /etc/nginx/sites-enabled/hynet
rm -f /etc/nginx/sites-enabled/default
sed -i 's/# server_tokens off;/server_tokens off;/' /etc/nginx/nginx.conf
nginx -t && systemctl reload nginx

log "Queue worker & scheduler (systemd)"
cp $APP_DIR/deploy/systemd/hynet-queue.service /etc/systemd/system/
cp $APP_DIR/deploy/systemd/hynet-scheduler.service /etc/systemd/system/
cp $APP_DIR/deploy/systemd/hynet-scheduler.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now hynet-queue.service hynet-scheduler.timer
systemctl restart hynet-queue.service

log "Backup database harian"
install -m 750 $APP_DIR/deploy/backup-db.sh /usr/local/bin/hynet-backup-db
echo "15 2 * * * root /usr/local/bin/hynet-backup-db" > /etc/cron.d/hynet-backup

log "SELESAI"
echo "Buat akun admin:  sudo -H -u $APP_USER php $APP_DIR/artisan hynet:admin email-anda@domain"
echo "Lalu isi kunci Midtrans/SMTP di $APP_DIR/.env dan jalankan: sudo -H -u $APP_USER php $APP_DIR/artisan optimize"
