@php($title = 'Dokumentasi')
@extends('layouts.app')
@section('content')
<section class="container-x py-16">
    <h1 class="text-4xl font-bold">Dokumentasi & tutorial</h1>
    <p class="mt-3 text-slate-600 dark:text-slate-400">Panduan memasang dan memakai layanan Hynet.</p>
    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($docs as $slug => $t)
            <a href="{{ route('docs.show', $slug) }}" class="card p-6 transition hover:shadow-md">
                <x-ui-icon name="book" class="h-6 w-6 text-brand-600"/>
                <h2 class="mt-3 font-semibold">{{ $t }}</h2>
            </a>
        @endforeach
    </div>
</section>
@endsection
