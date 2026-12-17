# Panduan deploy Hynet ke CT Debian 13

Panduan ini memasang website, dashboard pelanggan, panel admin, dan billing Hynet di **satu CT staging**. Semua perintah dijalankan **oleh Anda sendiri**; tidak ada password, token, atau private key yang perlu dikirim ke siapa pun.

> Ringkas: buat CT → pasang git + deploy key → clone repo → jalankan `deploy/install.sh` → port forwarding di CHR → atur Cloudflare → isi kunci Midtrans → uji.

---

## 1. Buat CT di Proxmox

| Item | Nilai |
| --- | --- |
| Template | Debian 13 (trixie) standard |
| Jenis | Unprivileged, nesting **tidak** perlu |
| CPU | 2 vCPU |
| RAM | 4 GB (swap 1 GB) |
| Disk | 40 GB di storage SSD |
| Jaringan | Bridge yang terhubung ke CHR, IP statis, contoh `10.66.10.12/24`, gateway `10.66.10.1` (IP CHR) |
| DNS | 1.1.1.1 dan 8.8.8.8 |
| Hostname | `hynet-app` |

Sesuaikan IP dengan subnet Anda. Di seluruh panduan, contoh IP CT = `10.66.10.12`.

## 2. Masuk ke CT

Gunakan konsol Proxmox (`pct enter <ID>` di host, atau tombol Console). **Tidak perlu** membuka port SSH ke internet.

## 3. Siapkan user dan deploy key GitHub (read-only)

```bash
apt update && apt install -y git sudo openssh-client
useradd --system --create-home --home-dir /home/hynet --shell /bin/bash hynet
sudo -u hynet ssh-keygen -t ed25519 -N "" -C "hynet-deploy" -f /home/hynet/.ssh/id_ed25519
cat /home/hynet/.ssh/id_ed25519.pub
```

Salin baris yang muncul (diawali `ssh-ed25519`), lalu di GitHub buka **repo hanzlucky/hynet → Settings → Deploy keys → Add deploy key**. Tempel, beri nama `ct-hynet-app`, **jangan** centang *Allow write access*.

## 4. Clone repo

```bash
mkdir -p /var/www/hynet && chown hynet:hynet /var/www/hynet
sudo -u hynet git clone git@github.com:hanzlucky/hynet.git /var/www/hynet
```

Ketik `yes` saat ditanya fingerprint github.com.

## 5. Jalankan installer

```bash
bash /var/www/hynet/deploy/install.sh
```

Script ini memasang Nginx, PHP 8.4, PostgreSQL, Redis, Node.js, Composer; membuat database dengan password acak (disimpan di `/root/.hynet-db-pass`); membuat `.env`; build aplikasi; mengisi data produk contoh; memasang queue worker, scheduler, dan backup database harian. Waktu proses sekitar 5 sampai 10 menit.

Jika versi Node.js dari Debian terlalu lama (butuh ≥ 20.19), pasang Node 22 dari NodeSource lalu jalankan ulang script.

## 6. Buat akun admin

```bash
sudo -u hynet php /var/www/hynet/artisan hynet:admin email-anda@domain.com --name="Nama Anda"
```

Password diminta di layar (tidak tampil dan tidak tersimpan di history). Panel admin: `https://hynet.my.id/admin`.

## 7. Port forwarding di CHR (tinjau dulu, lalu jalankan sendiri)

Website memakai port publik **8443** supaya port 443 di CHR tetap bisa dipakai SSTP. Hanya IP Cloudflare yang boleh masuk.

```routeros
/ip firewall address-list
add list=cloudflare address=173.245.48.0/20
add list=cloudflare address=103.21.244.0/22
add list=cloudflare address=103.22.200.0/22
add list=cloudflare address=103.31.4.0/22
add list=cloudflare address=141.101.64.0/18
add list=cloudflare address=108.162.192.0/18
add list=cloudflare address=190.93.240.0/20
add list=cloudflare address=188.114.96.0/20
add list=cloudflare address=197.234.240.0/22
add list=cloudflare address=198.41.128.0/17
add list=cloudflare address=162.158.0.0/15
add list=cloudflare address=104.16.0.0/13
add list=cloudflare address=104.24.0.0/14
add list=cloudflare address=172.64.0.0/13
add list=cloudflare address=131.0.72.0/22

/ip firewall nat
add chain=dstnat dst-address=157.15.66.253 protocol=tcp dst-port=8443 src-address-list=cloudflare \
    action=dst-nat to-addresses=10.66.10.12 to-ports=443 comment="hynet web via cloudflare"
```

Jika chain `forward` Anda default drop, tambahkan juga rule accept untuk `dst-address=10.66.10.12 protocol=tcp dst-port=443 src-address-list=cloudflare`. Lakukan `/export file=backup-sebelum-hynet` sebelum mengubah apa pun. Daftar IP Cloudflare terbaru: https://www.cloudflare.com/ips/

> Jika SSTP **tidak** dipakai di 443, Anda bisa langsung forward `dst-port=443` dan melewati Origin Rule di langkah 8.

## 8. Cloudflare

1. **DNS**: `A  hynet.my.id → 157.15.66.253` (Proxied, oranye) dan `CNAME  www → hynet.my.id` (Proxied). Untuk VPN nanti: `A  vpn-jkt → 157.15.66.253` (**DNS only**, abu-abu).
2. **Rules → Origin Rules → Create rule**: hostname sama dengan `hynet.my.id` atau `www.hynet.my.id` → *Destination Port* = `8443`.
3. **SSL/TLS → Overview**: mode **Full (strict)**.
4. **SSL/TLS → Origin Server → Create Certificate** (RSA, hostname `hynet.my.id, *.hynet.my.id`, 15 tahun). Di CT, tempel sertifikat dan private key langsung ke file (jangan kirim lewat chat):
   ```bash
   nano /etc/ssl/hynet/origin.pem   # tempel Origin Certificate
   nano /etc/ssl/hynet/origin.key   # tempel Private Key
   chmod 600 /etc/ssl/hynet/origin.key && nginx -t && systemctl reload nginx
   ```
5. **SSL/TLS → Edge Certificates**: Always Use HTTPS = On, Minimum TLS = 1.2.
6. **Aturan keamanan (WAF)**, lihat [langkah 8a](#8a-aturan-waf-cloudflare).
7. (Disarankan) **Authenticated Origin Pulls**, lihat [langkah 8b](#8b-authenticated-origin-pulls).

### 8a. Aturan WAF Cloudflare

Menu Cloudflare bisa sedikit berbeda: di dashboard baru namanya **Security → Security rules**, di dashboard lama **Security → WAF**.

**Rate limiting (paket Free hanya boleh 1 aturan, periode 10 detik):**

1. Buka domain `hynet.my.id` → **Security → Security rules → Create rule → Rate limiting rules**.
2. Nama: `Batasi login`.
3. Klik **Edit expression** lalu tempel:
   ```
   (http.request.uri.path in {"/login" "/register" "/forgot-password" "/reset-password"})
   ```
4. *Same characteristics*: **IP**. *When rate exceeds*: **10 requests** per **10 seconds**.
5. *Then take action*: **Block**, durasi **10 seconds**. Klik **Deploy**.

Aplikasi juga sudah membatasi login 5 kali per menit per akun, jadi aturan ini lapisan tambahan.

**Skip untuk webhook pembayaran:**

1. **Security → Security rules → Create rule → Custom rules**.
2. Nama: `Izinkan webhook pembayaran`.
3. **Edit expression**, tempel:
   ```
   starts_with(http.request.uri.path, "/webhooks/")
   ```
4. *Then take action*: **Skip**. Centang **All remaining custom rules** dan **Rate limiting rules**. Klik **Deploy**, lalu pastikan aturan ini berada **paling atas**.
5. Di **Security → Settings** (atau **Security → Bots**), pastikan **Bot Fight Mode = Off**. Di paket Free, Bot Fight Mode tidak bisa dikecualikan per path dan bisa memblokir webhook Midtrans/Lynk.

### 8b. Authenticated Origin Pulls

Tujuannya: server hanya mau melayani koneksi yang benar-benar datang dari Cloudflare. **Urutan penting**: nyalakan di Cloudflare dulu, baru di Nginx. Kalau terbalik, website akan error 400.

1. Cloudflare: **SSL/TLS → Origin Server → tab Authenticated Origin Pulls → bagian Global → On**. (Syarat: mode SSL sudah Full (strict).)
2. Di CT, unduh CA milik Cloudflare dan aktifkan di Nginx:
   ```bash
   curl -fsSL https://developers.cloudflare.com/ssl/static/authenticated_origin_pull_ca.pem \
     -o /etc/ssl/hynet/cloudflare-origin-pull-ca.pem
   sed -i 's|# ssl_client_certificate|ssl_client_certificate|; s|# ssl_verify_client on;|ssl_verify_client on;|' \
     /etc/nginx/sites-available/hynet
   nginx -t && systemctl reload nginx
   ```
3. Uji:
   - Buka `https://hynet.my.id` di browser: harus tetap tampil normal.
   - Dari CT: `curl -k -s -o /dev/null -w '%{http_code}\n' https://127.0.0.1` harus menghasilkan **400** (karena tidak membawa sertifikat Cloudflare).
4. Jika website malah error, batalkan dengan:
   ```bash
   sed -i 's|^\(\s*\)ssl_client_certificate|\1# ssl_client_certificate|; s|^\(\s*\)ssl_verify_client on;|\1# ssl_verify_client on;|' \
     /etc/nginx/sites-available/hynet
   nginx -t && systemctl reload nginx
   ```

Catatan: sertifikat Global dipakai bersama semua pengguna Cloudflare, jadi ini memastikan trafik lewat jaringan Cloudflare, ditambah firewall CHR yang hanya menerima IP Cloudflare. Sumber: [dokumentasi Cloudflare](https://developers.cloudflare.com/ssl/origin-configuration/authenticated-origin-pull/set-up/global/).

## 9. Midtrans (sandbox dulu)

1. Login dashboard Midtrans, pindah ke **Sandbox**. Buka **Settings → Access Keys**.
2. Di CT, edit `.env` dan isi:
   ```bash
   nano /var/www/hynet/.env
   # MIDTRANS_SERVER_KEY=...   MIDTRANS_CLIENT_KEY=...   MIDTRANS_PRODUCTION=false
   sudo -u hynet php /var/www/hynet/artisan optimize
   ```
3. **Settings → Payment → Notification URL**: `https://hynet.my.id/webhooks/midtrans`
4. Pastikan metode GoPay/QRIS aktif di sandbox.
5. Uji: order paket, tekan *Bayar dengan QRIS*, lalu bayar memakai simulator QRIS sandbox Midtrans. Invoice harus berubah menjadi **Lunas** dan layanan muncul di panel admin dengan status provisioning `manual`.

Setelah akun production Midtrans disetujui: ganti kunci ke production, set `MIDTRANS_PRODUCTION=true`, ulangi langkah 3 di mode Production, lalu `artisan optimize`.

## 10. Lynk.id (opsional)

1. Di Lynk.id, simpan webhook URL `https://hynet.my.id/webhooks/lynk`, lalu salin *merchant key* ke `LYNK_MERCHANT_KEY` di `.env`.
2. Isi kolom *Tautan produk Lynk.id* di setiap paket (admin → Paket & harga).
3. Set `PAYMENT_GATEWAY=lynk` jika ingin Lynk menjadi kasir default.
4. Lakukan satu transaksi uji kecil. Jika webhook tidak membawa nomor invoice, pembayaran muncul di admin → **Webhook pembayaran** dan bisa dicocokkan manual dengan tombol *Cocokkan ke invoice*.

## 11. Email

Isi `MAIL_*` di `.env` dengan SMTP penyedia Anda (Brevo, Mailgun, Amazon SES, dsb.), ganti `MAIL_MAILER=smtp`, lalu `artisan optimize`. Sebelum diisi, email hanya ditulis ke log (`storage/logs`).

## 12. Login dengan Google (opsional)

Tombol "Masuk dengan Google" baru muncul setelah kunci Google diisi. Client secret hanya diisi di `.env` CT, jangan dikirim lewat chat.

1. Buka [Google Cloud Console](https://console.cloud.google.com/), buat project baru (misalnya `hynet`).
2. **APIs & Services → OAuth consent screen**: pilih *External*, isi nama aplikasi `Hynet`, email support, logo (opsional), domain `hynet.my.id`, serta link kebijakan privasi `https://hynet.my.id/kebijakan-privasi` dan syarat `https://hynet.my.id/syarat-ketentuan`. Scope cukup `email`, `profile`, `openid`. Lalu tekan **Publish app** agar semua akun Google bisa login (scope dasar ini tidak perlu verifikasi Google).
3. **APIs & Services → Credentials → Create credentials → OAuth client ID**: tipe *Web application*.
   - Authorized JavaScript origins: `https://hynet.my.id`
   - Authorized redirect URIs: `https://hynet.my.id/auth/google/callback`
4. Salin Client ID dan Client secret ke `.env` di CT:
   ```bash
   nano /var/www/hynet/.env
   # GOOGLE_CLIENT_ID=...apps.googleusercontent.com
   # GOOGLE_CLIENT_SECRET=...
   sudo -u hynet php /var/www/hynet/artisan optimize
   ```
5. Uji di jendela incognito: `https://hynet.my.id/login` → Masuk dengan Google. Pelanggan baru diarahkan ke Profil untuk mengisi nomor WhatsApp.

Akun lama dengan email yang sama otomatis tertaut ke Google. Pelanggan Google bisa membuat password sendiri di menu Profil.

## 13. Update ke versi terbaru

```bash
bash /var/www/hynet/deploy/update.sh
```

**Satu kali setelah update 18 Des 2026 (harga baru + trial):** jalankan seeder agar harga, paket trial 3 hari, dan kupon `HYNETBARU` masuk:

```bash
sudo -u hynet php /var/www/hynet/artisan db:seed --force
```

Perhatian: seeder menimpa harga produk bawaan. Kalau setelah ini Anda mengubah harga lewat admin, jangan jalankan seeder lagi.

## Aktivasi otomatis ke CHR (VPN Remote)

Tanpa langkah ini sistem berjalan dalam mode **manual**: setelah lunas, sistem tetap menyiapkan username, password, IP tunnel (`10.100.0.x`), dan 5 port remote, lalu admin menjalankan **Script CHR** (admin → Layanan → menu ⋮) dan menekan **Tandai aktif**.

Untuk mode **otomatis** (buat akun, port forward, isolir saat expired, aktif kembali saat perpanjang):

1. **Tinjau** `deploy/chr/setup-hynet.rsc`, sesuaikan nilai `<...>`, backup CHR (`/export file=sebelum-hynet`), lalu jalankan bagian per bagian di terminal CHR. Script ini tidak mengubah profile default atau akun pengguna lama.
2. Di terminal CHR, buat user API sendiri (password acak, jangan dikirim lewat chat):
   ```routeros
   /user add name=hynet-api group=hynet-api address=10.66.15.2/32 password=<PASSWORD_ACAK>
   ```
3. Admin Hynet → **Infrastruktur → Node → JKT-01**: isi IP API (IP CHR di jaringan server, mis. `10.66.15.1`), user & password API, IPsec secret, IP publik `157.15.66.253`, pool `10.100.0.0/16`, IP tunnel CHR `10.100.0.1`.
4. Di CT: set `PROVISIONING_DRIVER=routeros` di `.env`, lalu
   ```bash
   sudo -u hynet php /var/www/hynet/artisan optimize && systemctl restart hynet-queue
   ```
5. Uji dengan satu order: akun muncul di `/ppp secret print where comment~"hynet"` dan port di `/ip firewall nat print where comment~"hynet:svc"`.

Pelanggan cukup menempel script dari halaman layanan ke router mereka. Remote: Winbox `vpn-jkt.hynet.my.id:<port>`, web OLT/ONT `http://vpn-jkt.hynet.my.id:<port>`.

## Daftar uji setelah deploy

- [ ] `https://hynet.my.id` tampil, mode gelap/terang berfungsi
- [ ] Daftar akun, login, lupa password (cek email/log)
- [ ] Order paket, invoice terbuat, QRIS tampil
- [ ] Bayar via simulator sandbox, invoice lunas otomatis
- [ ] Webhook ganda tidak membuat layanan ganda (admin → Webhook pembayaran)
- [ ] Admin: ubah harga paket, buat kupon, tandai layanan aktif, balas tiket
- [ ] `systemctl status hynet-queue hynet-scheduler.timer` aktif
- [ ] File backup muncul di `/var/backups/hynet` keesokan harinya
