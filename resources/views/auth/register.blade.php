@php($title = 'Buat akun Hynet')
@php($subtitle = 'Daftar sekali, order layanan kapan saja.')
@extends('layouts.auth')
@section('content')
@include('partials.google-button', ['label' => 'Daftar dengan Google'])
<form method="POST" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="name">Nama lengkap</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        @error('email')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="phone">No. WhatsApp</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxx" required autocomplete="tel">
            @error('phone')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="company">Perusahaan / ISP <span class="text-slate-400">(opsional)</span></label>
            <input class="input" id="company" name="company" value="{{ old('company') }}" autocomplete="organization">
        </div>
    </div>
    <div>
        <label class="label" for="password">Password</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
        <p class="mt-1 text-xs text-slate-500">Minimal 10 karakter, kombinasi huruf dan angka.</p>
        @error('password')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">Ulangi password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="terms" value="1" class="mt-0.5 rounded border-slate-300" @checked(old('terms'))>
        <span>Saya menyetujui <a href="{{ route('terms') }}" target="_blank" class="text-brand-600 underline">Syarat & Ketentuan</a> dan <a href="{{ route('privacy') }}" target="_blank" class="text-brand-600 underline">Kebijakan Privasi</a>.</span></label>
    @error('terms')<p class="error">{{ $message }}</p>@enderror
    <button class="btn-primary w-full">Daftar</button>
</form>
<p class="mt-6 text-center text-sm">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand-600 dark:text-brand-400">Masuk</a></p>
@endsection
