@extends('layouts.app')
@section('content')
<section class="container-x max-w-3xl py-16">
    <article class="prose-x">
        <h1 class="text-4xl font-bold">{{ $title }}</h1>
        <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">Draf awal. Tinjau dan sesuaikan sebelum dipublikasikan.</p>
        @include('legal.'.$doc)
    </article>
</section>
@endsection
