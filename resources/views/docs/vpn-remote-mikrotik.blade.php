<p>Setelah layanan VPN Remote aktif, semua yang Anda perlukan ada di halaman <strong>Layanan Saya → Detail</strong>.</p>
<h2>1. Atur tujuan remote</h2>
<p>Setiap langganan mendapat 1 port remote. Bawaannya mengarah ke Winbox router Anda (8291). Ingin remote OLT atau ONT? Ganti tujuannya di bagian <em>Atur tujuan remote</em>: isi IP lokal perangkat dan port-nya (80, 443, atau 8080), atau ketik <code>router</code> untuk MikroTik itu sendiri. Butuh remote beberapa perangkat sekaligus? Pakai <em>Tambah port remote</em> di halaman layanan (dibayar prorata, tanpa langganan baru).</p>
<h2>2. Tempel script</h2>
<p>Salin script dari dashboard (pilih L2TP/IPsec atau SSTP), buka Winbox → <strong>New Terminal</strong>, tempel, lalu tekan Enter. Script membuat interface <code>hynet-remote</code> dan aturan NAT berlabel <code>hynet</code>. Aman dijalankan ulang kapan saja.</p>
<h2>3. Remote dari mana saja</h2>
<p>Gunakan alamat di tabel <em>Alamat remote</em>, contoh:</p>
<ul>
    <li>Winbox: <code>remote.hynet.my.id:20000</code></li>
    <li>Web OLT: <code>http://remote.hynet.my.id:20001</code></li>
</ul>
<h2>Cek koneksi</h2>
<pre>/interface print where name=hynet-remote
/ip firewall nat print where comment~"hynet"</pre>
<p>Status <strong>R</strong> (running) berarti tunnel tersambung.</p>
<h3>Tips keamanan</h3>
<ul>
    <li>Jangan bagikan password VPN. Satu akun untuk satu router.</li>
    <li>Ganti password default Winbox, OLT, dan ONT karena port remote bisa diakses dari internet.</li>
    <li>Jika masa aktif habis, akses remote diisolir otomatis dan aktif kembali setelah perpanjangan. Script tidak perlu ditempel ulang.</li>
</ul>
