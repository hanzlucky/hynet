<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="flex min-h-screen flex-col">
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur dark:border-slate-800/70 dark:bg-slate-950/80">
    <nav class="container-x flex h-16 items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold text-slate-900 dark:text-white">
            <x-logo/> <span class="text-lg">{{ config('hynet.brand') }}</span>
        </a>
        <div class="hidden items-center gap-1 md:flex">
            <a href="{{ route('products.index') }}" class="btn-ghost">Produk</a>
            <a href="{{ route('home') }}#harga" class="btn-ghost">Harga</a>
            <a href="{{ route('docs.index') }}" class="btn-ghost">Dokumentasi</a>
            <a href="{{ route('contact') }}" class="btn-ghost">Kontak</a>
        </div>
        <div class="flex items-center gap-2">
            <x-theme-toggle/>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary hidden sm:inline-flex">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost hidden sm:inline-flex">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary hidden sm:inline-flex">Daftar</a>
            @endauth
            <button class="btn-ghost !p-2 md:hidden" data-toggle="mobile-nav" aria-label="Menu"><x-ui-icon name="menu"/></button>
        </div>
    </nav>
    <div id="mobile-nav" class="hidden border-t border-slate-200 md:hidden dark:border-slate-800">
        <div class="container-x flex flex-col gap-1 py-3">
            <a href="{{ route('products.index') }}" class="btn-ghost justify-start">Produk</a>
            <a href="{{ route('home') }}#harga" class="btn-ghost justify-start">Harga</a>
            <a href="{{ route('docs.index') }}" class="btn-ghost justify-start">Dokumentasi</a>
            <a href="{{ route('contact') }}" class="btn-ghost justify-start">Kontak</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary">Daftar</a>
            @endauth
        </div>
    </div>
</header>

<main class="flex-1">
    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
    <div class="container-x grid gap-8 py-12 md:grid-cols-4">
        <div class="md:col-span-2">
            <div class="flex items-center gap-2.5 font-bold text-slate-900 dark:text-white"><x-logo/> {{ config('hynet.brand') }}</div>
            <p class="mt-3 max-w-sm text-sm">Layanan jaringan, VPN, dan infrastruktur cloud untuk ISP, teknisi jaringan, dan NOC di Indonesia. Node utama di Jakarta.</p>
        </div>
        <div>
            <h4 class="text-sm font-semibold">Layanan</h4>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach(\App\Models\Product::active()->get() as $p)
                    <li><a href="{{ route('products.show', $p) }}" class="hover:text-brand-600">{{ $p->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h4 class="text-sm font-semibold">Perusahaan</h4>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('docs.index') }}" class="hover:text-brand-600">Dokumentasi</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-brand-600">Kontak</a></li>
                <li><a href="{{ route('terms') }}" class="hover:text-brand-600">Syarat & Ketentuan</a></li>
                <li><a href="{{ route('privacy') }}" class="hover:text-brand-600">Kebijakan Privasi</a></li>
                <li><a href="{{ route('refund') }}" class="hover:text-brand-600">Kebijakan Refund</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-slate-200 py-6 text-center text-xs text-slate-500 dark:border-slate-800">© {{ date('Y') }} {{ config('hynet.brand') }} · hynet.my.id</div>
</footer>
</body>
</html>
