<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="bg-slate-50 dark:bg-slate-950">
<div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
    <div class="absolute right-4 top-4"><x-theme-toggle/></div>
    <a href="{{ route('home') }}" class="mb-8 flex items-center gap-2.5 text-xl font-bold text-slate-900 dark:text-white"><x-logo class="h-10 w-10"/> {{ config('hynet.brand') }}</a>
    <div class="card w-full max-w-md p-8">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        @isset($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endisset
        @if (session('status'))
            <div class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('status') }}</div>
        @endif
        <div class="mt-6">@yield('content')</div>
    </div>
</div>
</body>
</html>
