<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="bg-slate-50 dark:bg-slate-950">
@php
$nav = [
    ['dashboard', 'home', 'Dashboard'],
    ['services.index', 'server', 'Layanan Saya'],
    ['invoices.index', 'receipt', 'Invoice & Pembayaran'],
    ['tickets.index', 'chat', 'Tiket Support'],
    ['products.index', 'list', 'Order Layanan'],
    ['docs.index', 'book', 'Dokumentasi'],
    ['profile.edit', 'user', 'Profil'],
];
@endphp
<div class="flex min-h-screen">
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex dark:border-slate-800 dark:bg-slate-900">
        <a href="{{ route('home') }}" class="flex h-16 items-center gap-2.5 border-b border-slate-200 px-6 font-bold text-slate-900 dark:border-slate-800 dark:text-white"><x-logo/> {{ config('hynet.brand') }}</a>
        <nav class="flex-1 space-y-1 p-4">
            @foreach($nav as [$route, $icon, $label])
                @php $active = request()->routeIs(\Illuminate\Support\Str::before($route, '.').'*'); @endphp
                <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    <x-ui-icon :name="$icon"/> {{ $label }}
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 p-4 dark:border-slate-800">
            @csrf
            <button class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><x-ui-icon name="logout"/> Keluar</button>
        </form>
    </aside>

    <div class="flex flex-1 flex-col lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-900/80">
            <div class="flex items-center gap-3">
                <button class="btn-ghost !p-2 lg:hidden" data-toggle="sidebar" aria-label="Menu"><x-ui-icon name="menu"/></button>
                <h1 class="text-lg font-semibold">{{ $title ?? 'Dashboard' }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <x-theme-toggle/>
                <span class="hidden text-sm sm:block">{{ auth()->user()->name }}</span>
            </div>
        </header>
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @if (session('status') && ! in_array(session('status'), ['profile-information-updated', 'password-updated']))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                    @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
