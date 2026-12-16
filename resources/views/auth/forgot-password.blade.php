@php($title = 'Lupa password')
@php($subtitle = 'Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru.')
@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        @error('email')<p class="error">{{ $message }}</p>@enderror
    </div>
    <button class="btn-primary w-full">Kirim tautan reset</button>
</form>
<p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="text-brand-600 dark:text-brand-400">Kembali ke halaman masuk</a></p>
@endsection
