# =====================================================================
# Setup awal CHR untuk Hynet (RouterOS v6.49 / v7)
# TINJAU DULU sebelum dijalankan. Jalankan /export file=sebelum-hynet sebagai backup.
# Ganti nilai yang ditandai <...>. Script ini hanya MENAMBAH objek ber-comment "hynet".
# DNS (Cloudflare, DNS only/awan abu-abu): vpn-jkt.hynet.my.id dan remote.hynet.my.id -> 157.15.66.253
# Script ini TIDAK membuat akun pelanggan;
# akun & port forward dibuat otomatis oleh website (atau manual via "Script CHR" di admin).
# =====================================================================

# --- 1. Profile PPP & IP tunnel ---
/ppp profile
add name=hynet-remote local-address=10.100.0.1 dns-server=1.1.1.1 use-encryption=yes only-one=yes \
    change-tcp-mss=yes comment="hynet: VPN Remote"
add name=hynet-speedtest local-address=10.100.0.1 dns-server=1.1.1.1 use-encryption=yes only-one=yes \
    change-tcp-mss=yes rate-limit=50M/50M comment="hynet: VPN Speedtest"

# --- 2. Server VPN ---
# PENTING: CHR ini juga melayani pengguna lain. Bagian ini TIDAK mengubah default-profile atau
# metode autentikasi server, karena setiap akun Hynet sudah menyebut profile-nya sendiri.
# Cek dulu kondisi sekarang:
#   /interface l2tp-server server print
#   /interface sstp-server server print
# L2TP: aktifkan IPsec opsional (pengguna lama tanpa IPsec tetap bisa). Ganti <IPSEC_SECRET>,
# lalu isi nilai yang sama di admin Hynet > Node. Jika ipsec-secret sudah ada, pakai yang lama.
/interface l2tp-server server set enabled=yes use-ipsec=yes ipsec-secret=<IPSEC_SECRET>
# SSTP: jika belum aktif, buat sertifikat lalu aktifkan (lewati jika sudah aktif):
# (pakai hynet-ca dari bagian 7; buat dulu CA-nya jika belum ada)
# /certificate add name=hynet-sstp common-name=vpn-jkt.hynet.my.id
# /certificate sign hynet-sstp ca=hynet-ca
# /interface sstp-server server set enabled=yes certificate=hynet-sstp
# PPTP sebaiknya dimatikan jika tidak ada pengguna lama yang masih memakainya:
# /interface pptp-server server set enabled=no

# --- 3. NAT ---
# Balasan remote lewat tunnel kini dibuat OTOMATIS per pelanggan oleh website:
#   chain=srcnat dst-address=<IP tunnel pelanggan> action=src-nat to-addresses=10.100.0.1 comment="hynet:svc:<id>:snat"
# Rule generik masquerade dst 10.100.0.0/16 tidak diperlukan lagi (boleh dihapus jika sudah dibuat).
/ip firewall nat
# Internet untuk VPN Speedtest
add chain=srcnat src-address=10.100.0.0/16 out-interface=<INTERFACE_WAN> action=masquerade comment="hynet: speedtest internet"

# --- 4. Isolasi antar pelanggan ---
/ip firewall filter
add chain=forward src-address=10.100.0.0/16 dst-address=10.100.0.0/16 action=drop comment="hynet: isolasi antar pelanggan"
add chain=forward src-address=10.100.0.0/16 dst-address=10.66.15.0/24 action=drop comment="hynet: pelanggan tidak boleh ke jaringan server"

# --- 5. Proteksi brute force SSTP (pola 3 tahap: >3 koneksi baru per menit = blok 1 hari) ---
# L2TP/IPsec mengandalkan password acak 20 karakter dari sistem + IPsec secret.
/ip firewall filter
add chain=input protocol=tcp dst-port=443 src-address-list=hynet-bruteforce action=drop comment="hynet: blok brute force"
add chain=input protocol=tcp dst-port=443 connection-state=new src-address-list=hynet-stage3 action=add-src-to-address-list address-list=hynet-bruteforce address-list-timeout=1d comment="hynet: brute force"
add chain=input protocol=tcp dst-port=443 connection-state=new src-address-list=hynet-stage2 action=add-src-to-address-list address-list=hynet-stage3 address-list-timeout=1m comment="hynet: brute force"
add chain=input protocol=tcp dst-port=443 connection-state=new src-address-list=hynet-stage1 action=add-src-to-address-list address-list=hynet-stage2 address-list-timeout=1m comment="hynet: brute force"
add chain=input protocol=tcp dst-port=443 connection-state=new action=add-src-to-address-list address-list=hynet-stage1 address-list-timeout=1m comment="hynet: brute force"
# Catatan: rule di atas ditambahkan di akhir chain input. Pindahkan ke atas rule "accept" yang ada (drag di Winbox).

# --- 6. User API khusus untuk website (hak minimum) ---
/user group add name=hynet-api policy=api,read,write,test,!local,!telnet,!ssh,!ftp,!reboot,!policy,!winbox,!password,!web,!sniff,!sensitive,!romon
# Buat user dengan password acak panjang. Ketik sendiri di terminal CHR, JANGAN kirim lewat chat:
# /user add name=hynet-api group=hynet-api address=10.66.15.2/32 password=<PASSWORD_ACAK>
# Isi user & password yang sama di admin Hynet > Node (tersimpan terenkripsi).

# --- 7. API-SSL hanya dari CT website ---
# RouterOS 6.49 butuh CA lokal untuk sign sertifikat API (sign tanpa CA = "CA not found").
# Cek dulu: /certificate print. Lewati baris yang objeknya sudah ada.
# Jika hynet-api-cert sudah dibuat tapi gagal sign, hapus dulu: /certificate remove hynet-api-cert
/certificate add name=hynet-ca common-name=hynet-ca days-valid=3650 key-usage=key-cert-sign,crl-sign
/certificate sign hynet-ca
# TUNGGU sampai sign selesai (beberapa detik s.d. 1 menit): /certificate print harus menunjukkan flag KLAT
# (K = ada private key, A = authority, T = trusted) untuk hynet-ca, baru lanjut.
/certificate add name=hynet-api-cert common-name=chr-api days-valid=3650 key-usage=tls-server
/certificate sign hynet-api-cert ca=hynet-ca
# TUNGGU lagi sampai hynet-api-cert punya flag K dan I (I = issued, sudah ditandatangani hynet-ca), baru jalankan /ip service di bawah.
# Cek dulu: /ip service print detail where name~"api"
# Jika api-ssl SUDAH dipakai dari IP lain, jangan timpa address-nya: tambahkan 10.66.15.2/32 ke daftar yang ada,
# mis. address=10.66.15.2/32,<IP_LAMA>. Jika belum dipakai, cukup baris ini:
/ip service set api-ssl disabled=no port=8729 address=10.66.15.2/32 certificate=hynet-api-cert
# API tanpa TLS (8728) tidak dibutuhkan website. Matikan HANYA jika tidak ada aplikasi lain yang memakainya:
# /ip service set api disabled=yes
