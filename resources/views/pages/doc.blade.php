@extends('layouts.app')
@section('content')
<section class="container-x grid gap-10 py-16 lg:grid-cols-4">
    <aside class="lg:col-span-1">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dokumentasi</p>
        <nav class="mt-3 space-y-1">
            @foreach($docs as $s => $t)
                <a href="{{ route('docs.show', $s) }}" class="block rounded-lg px-3 py-2 text-sm {{ $s === $slug ? 'bg-brand-50 font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $t }}</a>
            @endforeach
        </nav>
    </aside>
    <article class="prose-x lg:col-span-3">
        <h1 class="text-3xl font-bold">{{ $title }}</h1>
        @include('docs.'.$slug)
    </article>
</section>
@endsection
