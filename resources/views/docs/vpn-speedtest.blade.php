<p>VPN Speedtest memberi jalur internet melalui node Hynet di Jakarta untuk pengujian koneksi dan kualitas jaringan.</p>
<h2>Pemasangan</h2>
<p>Cara memasang sama dengan <a href="{{ route('docs.show', 'vpn-remote-mikrotik') }}">VPN Remote</a>. Perbedaannya, arahkan trafik pengujian (misalnya ke server speedtest) melalui interface <code>hynet</code> dengan route atau mangle.</p>
<pre>/ip route add dst-address=0.0.0.0/0 gateway=hynet routing-table=via-hynet</pre>
<p>Batas bandwidth mengikuti paket yang Anda pilih.</p>
