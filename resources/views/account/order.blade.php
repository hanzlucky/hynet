@php($title = 'Order '.$plan->product->name)
@extends('layouts.account')
@section('content')
<div class="mx-auto max-w-2xl">
    <form method="POST" id="order-form" action="{{ route('order.store', $plan) }}" class="card space-y-6 p-6 sm:p-8">
        @csrf
        <div>
            <p class="text-sm text-slate-500">Produk</p>
            <h2 class="text-xl font-semibold">{{ $plan->product->name }}</h2>
        </div>
        @if($plan->is_trial)
            <div class="rounded-xl border border-dashed border-brand-300 bg-brand-50/60 p-4 text-sm dark:border-brand-500/40 dark:bg-brand-500/5">
                <p class="font-semibold text-slate-900 dark:text-white">Trial gratis {{ $plan->duration_days }} hari</p>
                <p class="mt-1 text-slate-600 dark:text-slate-400">Langsung aktif tanpa pembayaran. Satu kali per akun. Setelah trial selesai, perpanjang dengan paket bulanan agar layanan tetap jalan.</p>
            </div>
            @if(blank(auth()->user()->phone))
                <div>
                    <label class="label" for="phone">Nomor WhatsApp</label>
                    <input class="input" id="phone" name="phone" inputmode="tel" placeholder="08xxxxxxxxxx" value="{{ old('phone') }}" required>
                    <p class="mt-1 text-xs text-slate-500">Dipakai untuk info aktivasi dan pengingat masa aktif. Tersimpan di profil Anda.</p>
                    @error('phone')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif
            @error('plan')<p class="error">{{ $message }}</p>@enderror
        @else
        <div>
            <p class="label">Durasi berlangganan</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($plans as $p)
                    <a href="{{ route('order.create', $p) }}" class="flex items-center justify-between rounded-lg border px-4 py-3 text-sm {{ $p->id === $plan->id ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10' : 'border-slate-200 hover:border-slate-300 dark:border-slate-700' }}">
                        <span class="font-medium text-slate-900 dark:text-white">{{ $p->durationLabel() }}</span>
                        <span><x-rupiah :value="$p->price"/></span>
                    </a>
                @endforeach
            </div>
        </div>
        <div>
            <label class="label" for="coupon">Kode kupon <span class="text-slate-400">(opsional)</span></label>
            <input class="input" id="coupon" name="coupon" value="{{ old('coupon') }}">
            @error('coupon')<p class="error">{{ $message }}</p>@enderror
            @error('plan')<p class="error">{{ $message }}</p>@enderror
        </div>
        @endif
        <div class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800/50">
            <div class="flex justify-between"><span>{{ $plan->product->name }} · {{ $plan->durationLabel() }}</span><span><x-rupiah :value="$plan->price"/></span></div>
            <div class="mt-2 flex justify-between border-t border-slate-200 pt-2 font-semibold text-slate-900 dark:border-slate-700 dark:text-white"><span>Total</span><span><x-rupiah :value="$plan->price"/></span></div>
            @unless($plan->is_trial)<p class="mt-1 text-xs text-slate-500">Potongan kupon dihitung di invoice.</p>@endunless
        </div>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="agree" value="1" class="mt-0.5" required> <span>Saya menyetujui <a href="{{ route('terms') }}" target="_blank" class="text-brand-600 underline">Syarat & Ketentuan</a> dan <a href="{{ route('refund') }}" target="_blank" class="text-brand-600 underline">Kebijakan Refund</a>.</span></label>
        <button class="btn-primary w-full py-3">{{ $plan->is_trial ? "Aktifkan trial gratis" : "Buat invoice" }}</button>
    </form>
</div>
@endsection
