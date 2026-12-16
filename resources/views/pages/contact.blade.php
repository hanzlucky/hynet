@php($title = 'Kontak')
@extends('layouts.app')
@section('content')
<section class="container-x grid gap-10 py-16 lg:grid-cols-2">
    <div>
        <h1 class="text-4xl font-bold">Hubungi kami</h1>
        <p class="mt-3 text-slate-600 dark:text-slate-400">Pertanyaan soal layanan, kerja sama, atau kebutuhan khusus? Kirim pesan dan kami balas lewat email.</p>
        <ul class="mt-8 space-y-4 text-sm">
            <li class="flex items-center gap-3"><x-ui-icon name="mail" class="text-brand-600"/> {{ config('hynet.support_email') }}</li>
            @if(config('hynet.support_whatsapp'))
                <li class="flex items-center gap-3"><x-ui-icon name="whatsapp" class="text-brand-600"/> <a href="https://wa.me/{{ config('hynet.support_whatsapp') }}" target="_blank" rel="noopener" class="hover:underline">WhatsApp support</a></li>
            @endif
            <li class="flex items-center gap-3"><x-ui-icon name="chat" class="text-brand-600"/> Pelanggan: gunakan tiket support di dashboard</li>
        </ul>
    </div>
    <div class="card p-6 sm:p-8">
        @if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('contact.send') }}" class="space-y-4">
            @csrf
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name') }}" required>@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email') }}" required>@error('email')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Pesan</label><textarea class="input" name="message" rows="5" required>{{ old('message') }}</textarea>@error('message')<p class="error">{{ $message }}</p>@enderror</div>
            <button class="btn-primary w-full">Kirim pesan</button>
        </form>
    </div>
</section>
@endsection
