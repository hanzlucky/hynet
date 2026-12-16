@php($title = 'Produk & Layanan')
@extends('layouts.app')
@section('content')
<section class="container-x py-16">
    <h1 class="text-4xl font-bold">Produk & layanan</h1>
    <p class="mt-3 max-w-2xl text-slate-600 dark:text-slate-400">Layanan jaringan dan cloud yang dikelola dari satu dashboard.</p>
    <div class="mt-10 space-y-6">
        @foreach($products as $p)
            <div class="card grid gap-6 p-6 md:grid-cols-3 md:p-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><x-ui-icon :name="$p->icon ?? 'server'" class="h-6 w-6"/></div>
                        <h2 class="text-xl font-semibold">{{ $p->name }}</h2>
                    </div>
                    <p class="mt-4 text-slate-600 dark:text-slate-400">{{ $p->description }}</p>
                    @if($p->features)
                        <ul class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                            @foreach($p->features as $f)<li class="flex gap-2"><x-ui-icon name="check" class="h-4 w-4 shrink-0 text-brand-600"/> {{ $f }}</li>@endforeach
                        </ul>
                    @endif
                </div>
                <div class="flex flex-col justify-center rounded-xl bg-slate-50 p-6 dark:bg-slate-800/50">
                    @if($p->startingPrice())
                        <p class="text-sm text-slate-500">Mulai dari</p>
                        <p class="text-3xl font-bold text-slate-900 dark:text-white"><x-rupiah :value="$p->startingPrice()"/><span class="text-base font-normal text-slate-500">/bulan</span></p>
                    @endif
                    <a href="{{ route('products.show', $p) }}" class="btn-primary mt-4">Lihat paket</a>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
