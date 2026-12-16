<p>Panduan ini memasang klien VPN di router MikroTik pelanggan agar bisa diremote lewat server Hynet. Ganti <code>USERNAME</code>, <code>PASSWORD</code>, dan <code>SERVER</code> dengan data di menu Layanan Saya.</p>
<h2>Opsi 1: L2TP/IPsec</h2>
<pre>/interface l2tp-client add name=hynet connect-to=SERVER user=USERNAME password=PASSWORD \
    use-ipsec=yes ipsec-secret=IPSEC_SECRET add-default-route=no disabled=no</pre>
<p><code>IPSEC_SECRET</code> tertera di halaman detail layanan.</p>
<h2>Opsi 2: SSTP</h2>
<pre>/interface sstp-client add name=hynet connect-to=SERVER user=USERNAME password=PASSWORD \
    add-default-route=no disabled=no</pre>
<h2>Cek koneksi</h2>
<pre>/interface print where name=hynet
/ip address print where interface=hynet</pre>
<p>Status <strong>R</strong> (running) berarti tunnel tersambung. Akses perangkat lewat alamat dan port yang tertera di dashboard.</p>
<h3>Tips keamanan</h3>
<ul>
    <li>Jangan bagikan password VPN. Satu akun untuk satu router.</li>
    <li>Ganti password default Winbox dan batasi akses <code>/ip service</code> ke alamat VPN saja.</li>
</ul>
