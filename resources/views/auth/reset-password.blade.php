@php($title = 'Buat password baru')
@extends('layouts.auth')
@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div>
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required>
        @error('email')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password">Password baru</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="password_confirmation">Ulangi password</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required>
    </div>
    <button class="btn-primary w-full">Simpan password</button>
</form>
@endsection
