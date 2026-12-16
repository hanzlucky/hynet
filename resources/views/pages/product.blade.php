@php($title = $product->name)
@php($description = $product->tagline)
@extends('layouts.app')
@section('content')
<section class="container-x py-16">
    <a href="{{ route('products.index') }}" class="text-sm text-brand-600 dark:text-brand-400">← Semua produk</a>
    <div class="mt-6 grid gap-10 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10"><x-ui-icon :name="$product->icon ?? 'server'" class="h-6 w-6"/></div>
                <h1 class="text-4xl font-bold">{{ $product->name }}</h1>
            </div>
            <p class="mt-4 text-lg text-slate-600 dark:text-slate-400">{{ $product->tagline }}</p>
            <p class="mt-6 leading-7">{{ $product->description }}</p>
        </div>
        @if($product->features)
            <div class="card p-6">
                <h2 class="font-semibold">Fitur</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach($product->features as $f)<li class="flex gap-2"><x-ui-icon name="check" class="h-4 w-4 shrink-0 text-brand-600"/> {{ $f }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>
    <h2 class="mt-16 text-2xl font-bold">Pilih durasi</h2>
    <div class="mt-6">@include('partials.plan-cards', ['product' => $product])</div>
</section>
@endsection
