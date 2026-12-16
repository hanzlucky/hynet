#!/usr/bin/env bash
# Backup harian PostgreSQL, simpan 14 hari. Salin folder ini ke storage lain (PBS/NAS) secara berkala.
set -euo pipefail
DIR=/var/backups/hynet
mkdir -p $DIR && chmod 700 $DIR
sudo -u postgres pg_dump -Fc hynet > $DIR/hynet-$(date +%F).dump
cp /var/www/hynet/.env $DIR/env-$(date +%F).bak && chmod 600 $DIR/env-$(date +%F).bak
find $DIR -type f -mtime +14 -delete
