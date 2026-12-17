@php($title = 'Profil')
@extends('layouts.account')
@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <form method="POST" action="{{ route('user-profile-information.update') }}" class="card space-y-4 p-6">
        @csrf @method('PUT')
        <h2 class="text-lg font-semibold">Data akun</h2>
        @if(session('status') === 'profile-information-updated')<p class="text-sm text-emerald-600">Profil tersimpan.</p>@endif
        <div><label class="label">Nama</label><input class="input" name="name" value="{{ old('name', $user->name) }}" required>
            @error('name', 'updateProfileInformation')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Email</label><input class="input" type="email" name="email" value="{{ old('email', $user->email) }}" required>
            @error('email', 'updateProfileInformation')<p class="error">{{ $message }}</p>@enderror</div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">No. WhatsApp</label><input class="input" name="phone" value="{{ old('phone', $user->phone) }}" required>
                @error('phone', 'updateProfileInformation')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Perusahaan / ISP</label><input class="input" name="company" value="{{ old('company', $user->company) }}"></div>
        </div>
        <button class="btn-primary">Simpan</button>
    </form>
    <form method="POST" action="{{ route('user-password.update') }}" class="card space-y-4 p-6">
        @csrf @method('PUT')
        <h2 class="text-lg font-semibold">{{ $user->password ? 'Ganti password' : 'Buat password' }}</h2>
        @unless($user->password)<p class="text-sm text-slate-500">Akun Anda masuk lewat Google. Buat password jika ingin bisa masuk juga dengan email.</p>@endunless
        @if(session('status') === 'password-updated')<p class="text-sm text-emerald-600">Password diperbarui.</p>@endif
        @if($user->password)
        <div><label class="label">Password saat ini</label><input class="input" type="password" name="current_password" required autocomplete="current-password">
            @error('current_password', 'updatePassword')<p class="error">{{ $message }}</p>@enderror</div>
        @endif
        <div><label class="label">Password baru</label><input class="input" type="password" name="password" required autocomplete="new-password">
            @error('password', 'updatePassword')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Ulangi password baru</label><input class="input" type="password" name="password_confirmation" required></div>
        <button class="btn-primary">Ganti password</button>
    </form>
</div>
@endsection
