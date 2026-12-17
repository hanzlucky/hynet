@php($title = 'Masuk ke akun')
@php($subtitle = 'Kelola layanan VPN, IP Public, dan ACS Anda.')
@extends('layouts.auth')
@section('content')
@include('partials.google-button', ['label' => 'Masuk dengan Google'])
<form method="POST" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @error('email')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <div class="flex items-center justify-between">
            <label class="label" for="password">Password</label>
            <a href="{{ route('password.request') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-400">Lupa password?</a>
        </div>
        <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        @error('password')<p class="error">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya</label>
    <button class="btn-primary w-full">Masuk</button>
</form>
<p class="mt-6 text-center text-sm">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand-600 dark:text-brand-400">Daftar gratis</a></p>
@endsection
