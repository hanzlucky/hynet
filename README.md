# Hynet

Website, dashboard pelanggan, panel admin, dan billing untuk layanan **VPN Remote, VPN Speedtest, IP Public, dan GenieACS Cloud** (hynet.my.id).

## Stack

- Laravel 13 (PHP 8.4), Filament 5 (panel admin `/admin`), Laravel Fortify (auth)
- Blade + Tailwind CSS 4, mode gelap/terang
- PostgreSQL, Redis, queue `database`
- Pembayaran: Midtrans QRIS dinamis atau Lynk.id (modul `app/Payments`, bisa diganti)
- Provisioning: `manual` atau `routeros` (MikroTik API-SSL, `app/Provisioning`)

## Struktur penting

| Folder | Isi |
| --- | --- |
| `app/Payments` | Gateway Midtrans & Lynk, verifikasi signature webhook |
| `app/Services/PaymentService.php` | Satu pintu tandai lunas: idempotent, row lock, buat/perpanjang layanan |
| `app/Services/BillingService.php` | Invoice, kupon, buat QRIS |
| `app/Provisioning` | Manual & RouterOS PPP provisioner |
| `app/Console/Commands` | `hynet:lifecycle` (pengingat, suspend, terminate), `hynet:reconcile`, `hynet:admin` |
| `app/Filament` | Panel admin |
| `deploy/` | Script instalasi & update CT Debian 13, Nginx, systemd |

## Pengembangan lokal

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
npm run build && php artisan serve
php artisan test
```

Panduan produksi: lihat [DEPLOY.md](DEPLOY.md).
