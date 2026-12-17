@extends('layouts.app')
@section('content')
{{-- Hero --}}
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_50%_at_50%_0%,rgba(51,127,253,0.18),transparent)]"></div>
    <div class="pointer-events-none absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(148,163,184,0.12)_1px,transparent_1px),linear-gradient(to_bottom,rgba(148,163,184,0.12)_1px,transparent_1px)] bg-[size:40px_40px] [mask-image:radial-gradient(ellipse_at_top,black,transparent_70%)]"></div>
    <div class="container-x py-20 text-center sm:py-28">
        <span class="badge-blue"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span> Node Jakarta aktif · Trial VPN Remote 3 hari gratis</span>
        <h1 class="mx-auto mt-6 max-w-4xl text-4xl font-bold sm:text-6xl">Remote jaringan pelanggan Anda, <span class="bg-gradient-to-r from-brand-500 to-cyan-400 bg-clip-text text-transparent">kapan saja, dari mana saja.</span></h1>
        <p class="mx-auto mt-6 max-w-2xl text-lg text-slate-600 dark:text-slate-400">VPN Remote MikroTik mulai <strong class="text-slate-900 dark:text-white">Rp8.000/bulan</strong> untuk remote Winbox, OLT, atau ONT dari mana saja. Bayar QRIS, akun dibuat otomatis, script tinggal tempel.</p>
        <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Coba gratis 3 hari <x-ui-icon name="arrow" class="h-4 w-4"/></a>
            <a href="#harga" class="btn-secondary px-6 py-3 text-base">Lihat harga</a>
        </div>
        <div class="mx-auto mt-16 grid max-w-3xl grid-cols-2 gap-6 text-left sm:grid-cols-4">
            @foreach([['qr','Bayar QRIS','Semua e-wallet & m-banking'],['bolt','Aktif otomatis','Tanpa menunggu admin'],['shield','Aman','Akun terisolasi per pelanggan'],['clock','Fleksibel','1, 3, 6, 12 bulan']] as [$i,$t,$d])
                <div><x-ui-icon :name="$i" class="h-6 w-6 text-brand-600"/><p class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $t }}</p><p class="text-sm text-slate-500">{{ $d }}</p></div>
            @endforeach
        </div>
        <div class="mx-auto mt-16 max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 text-left shadow-2xl dark:border-slate-800">
            <div class="flex items-center gap-1.5 border-b border-white/10 px-4 py-3"><span class="h-3 w-3 rounded-full bg-red-400"></span><span class="h-3 w-3 rounded-full bg-amber-400"></span><span class="h-3 w-3 rounded-full bg-emerald-400"></span><span class="ml-3 text-xs text-slate-400">Winbox · New Terminal</span></div>
            <pre class="overflow-x-auto p-5 font-mono text-xs leading-6 text-slate-200 sm:text-sm"><span class="text-slate-500"># Salin dari dashboard Hynet, tempel, selesai.</span>
/interface l2tp-client add name=hynet-remote connect-to=vpn-jkt.hynet.my.id \
    user="hyn00012abc" password="••••••••" use-ipsec=yes disabled=no
/ip firewall nat add chain=dstnat in-interface=hynet-remote dst-port=20001 \
    action=dst-nat to-addresses=192.168.100.2 to-ports=80 comment="hynet OLT"
<span class="text-emerald-400">✓ Remote Winbox: remote.hynet.my.id:20000   OLT: http://remote.hynet.my.id:20001</span></pre>
        </div>
    </div>
</section>

{{-- Kenapa Hynet --}}
<section class="py-20">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center">
            <h2 class="text-3xl font-bold">Dibuat untuk teknisi & ISP lokal</h2>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Semua yang Anda butuhkan untuk remote jaringan pelanggan, tanpa ribet.</p>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['remote', 'Tujuan remote bebas diatur', 'Arahkan port remote ke Winbox 8291, web OLT, atau web ONT 80/443/8080. Ganti tujuannya kapan saja dari dashboard.'],
                ['bolt', 'Aktif otomatis', 'Bayar QRIS, akun VPN langsung dibuat di server. Tidak perlu menunggu admin membalas chat.'],
                ['list', 'Script siap tempel', 'Script L2TP atau SSTP lengkap dengan NAT ke OLT/ONT. Cocok untuk RouterOS v6 dan v7.'],
                ['clock', 'Isolir & aktif kembali otomatis', 'Pengingat H-7, H-3, H-1. Setelah perpanjang, akses kembali tanpa ganti script.'],
                ['shield', 'Aman dan terisolasi', 'Setiap akun terpisah dari pelanggan lain. Password acak 20 karakter dibuat sistem.'],
                ['qr', 'Harga bersahabat', 'Mulai Rp8.000/bulan dan semakin hemat untuk paket 12 bulan. Bayar pakai QRIS apa saja.'],
            ] as [$i, $t, $d])
                <div class="card p-6">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10"><x-ui-icon :name="$i" class="h-5 w-5"/></div>
                    <h3 class="mt-4 font-semibold">{{ $t }}</h3>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Produk --}}
<section class="border-t border-slate-200 bg-slate-50 py-20 dark:border-slate-800 dark:bg-slate-900/40">
    <div class="container-x">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-bold">Satu panel untuk semua kebutuhan jaringan</h2>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Pilih layanan sesuai kebutuhan. Semua dikelola dari dashboard yang sama.</p>
        </div>
        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-4">
            @foreach($products as $p)
                <a href="{{ route('products.show', $p) }}" class="card group p-6 transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><x-ui-icon :name="$p->icon ?? 'server'" class="h-6 w-6"/></div>
                    <h3 class="mt-4 font-semibold">{{ $p->name }}</h3>
                    <p class="mt-2 text-sm text-slate-500">{{ $p->tagline }}</p>
                    @if($p->startingPrice())<p class="mt-4 text-sm">Mulai <span class="font-semibold text-slate-900 dark:text-white"><x-rupiah :value="$p->startingPrice()"/></span>/bulan</p>@endif
                    <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-600 group-hover:gap-2 transition-all">Detail <x-ui-icon name="arrow" class="h-4 w-4"/></span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- Cara kerja --}}
<section class="py-20">
    <div class="container-x">
        <h2 class="text-center text-3xl font-bold">Aktif dalam hitungan menit</h2>
        <div class="mt-12 grid gap-8 md:grid-cols-4">
            @foreach(['Daftar akun','Pilih paket & durasi','Bayar dengan QRIS','Layanan aktif otomatis'] as $n => $step)
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-600 text-lg font-bold text-white">{{ $n + 1 }}</div>
                    <p class="mt-4 font-semibold text-slate-900 dark:text-white">{{ $step }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Harga --}}
<section id="harga" class="scroll-mt-20 border-t border-slate-200 bg-slate-50 py-20 dark:border-slate-800 dark:bg-slate-900/40">
    <div class="container-x">
        <div class="text-center">
            <h2 class="text-3xl font-bold">Paket & harga</h2>
            <p class="mt-3 text-slate-600 dark:text-slate-400">Harga sudah termasuk biaya transaksi. Makin lama berlangganan, makin hemat. Pelanggan baru: kode <span class="font-mono font-semibold text-brand-600">HYNETBARU</span> diskon 10%.</p>
        </div>
        <div class="mt-10 flex flex-wrap justify-center gap-2" role="tablist">
            @foreach($products as $i => $p)
                <button type="button" class="price-tab btn {{ $i === 0 ? 'bg-brand-600 text-white' : 'btn-secondary' }}" data-target="price-{{ $p->slug }}">{{ $p->name }}</button>
            @endforeach
        </div>
        @foreach($products as $i => $p)
            <div id="price-{{ $p->slug }}" class="price-panel mt-10 {{ $i === 0 ? '' : 'hidden' }}">
                @include('partials.plan-cards', ['product' => $p])
            </div>
        @endforeach
    </div>
    <script>
        document.querySelectorAll('.price-tab').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('.price-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.price-tab').forEach(t => { t.classList.remove('bg-brand-600','text-white'); t.classList.add('btn-secondary'); });
            document.getElementById(b.dataset.target).classList.remove('hidden');
            b.classList.remove('btn-secondary'); b.classList.add('bg-brand-600','text-white');
        }));
    </script>
</section>

{{-- FAQ --}}
<section class="py-20">
    <div class="container-x max-w-3xl">
        <h2 class="text-center text-3xl font-bold">Pertanyaan umum</h2>
        <div class="mt-10 divide-y divide-slate-200 dark:divide-slate-800">
            @foreach([
                ['Protokol VPN apa yang didukung?', 'Saat ini L2TP/IPsec dan SSTP, yang didukung MikroTik RouterOS v6 maupun v7. WireGuard menyusul.'],
                ['Berapa lama layanan aktif setelah bayar?', 'Pembayaran QRIS terkonfirmasi otomatis. Layanan diproses segera setelah pembayaran diterima dan statusnya bisa dipantau di dashboard.'],
                ['Apa yang terjadi saat masa aktif habis?', 'Kami kirim pengingat 7, 3, dan 1 hari sebelum berakhir. Setelah habis, layanan ditangguhkan dan bisa aktif kembali begitu diperpanjang.'],
                ['Apakah bisa dipakai untuk membuka situs yang diblokir?', 'Tidak. Layanan Hynet ditujukan untuk remote dan manajemen perangkat jaringan, pengujian koneksi, dan infrastruktur.'],
            ] as [$q, $a])
                <details class="group py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-slate-900 dark:text-white">{{ $q }}<span class="ml-4 text-slate-400 transition group-open:rotate-45">+</span></summary>
                    <p class="mt-3 text-slate-600 dark:text-slate-400">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section class="pb-20">
    <div class="container-x">
        <div class="rounded-3xl bg-gradient-to-br from-brand-600 to-brand-800 px-8 py-14 text-center text-white">
            <h2 class="text-3xl font-bold text-white">Siap remote jaringan Anda?</h2>
            <p class="mt-3 text-brand-100">Buat akun gratis dan aktifkan layanan pertama Anda hari ini.</p>
            <a href="{{ route('register') }}" class="btn mt-8 bg-white px-6 py-3 text-brand-700 hover:bg-brand-50">Daftar sekarang</a>
        </div>
    </div>
</section>
@endsection
