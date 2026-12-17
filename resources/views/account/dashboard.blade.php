@php($title = 'Dashboard')
@extends('layouts.account')
@section('content')
@if(blank(auth()->user()->phone))
    <div class="mb-4 flex flex-col gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900 sm:flex-row sm:items-center sm:justify-between dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
        <span>Lengkapi nomor WhatsApp Anda untuk menerima info aktivasi dan pengingat masa aktif.</span>
        <a href="{{ route('profile.edit') }}" class="btn-primary !py-1.5">Lengkapi profil</a>
    </div>
@endif
@foreach(\App\Models\Product::active()->get() as $tp)
    @if(($trial = $tp->trialPlan()) && ! $tp->trialUsedBy(auth()->user()))
        <div class="mb-4 flex flex-col gap-3 rounded-xl border border-dashed border-brand-300 bg-brand-50/60 px-4 py-3 text-sm text-slate-700 sm:flex-row sm:items-center sm:justify-between dark:border-brand-500/40 dark:bg-brand-500/5 dark:text-slate-300">
            <span><strong class="text-slate-900 dark:text-white">Coba {{ $tp->name }} gratis {{ $trial->duration_days }} hari.</strong> Langsung aktif, tanpa bayar.</span>
            <a href="{{ route('order.create', $trial) }}" class="btn-primary !py-1.5">Mulai trial gratis</a>
        </div>
    @endif
@endforeach
@foreach($expiring as $s)
    <div class="mb-4 flex flex-col gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
        <span class="flex items-center gap-2"><x-ui-icon name="bell" class="h-4 w-4"/> {{ $s->product->name }} #{{ $s->id }} berakhir {{ $s->daysLeft() <= 0 ? 'hari ini' : 'dalam '.$s->daysLeft().' hari' }} ({{ $s->expires_at->translatedFormat('d M Y') }}).</span>
        <a href="{{ route('services.show', $s) }}" class="btn-primary !py-1.5">Perpanjang</a>
    </div>
@endforeach
@foreach($unpaid as $inv)
    <div class="mb-4 flex flex-col gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900 sm:flex-row sm:items-center sm:justify-between dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
        <span>Invoice {{ $inv->number }} (<x-rupiah :value="$inv->total"/>) menunggu pembayaran.</span>
        <a href="{{ route('invoices.show', $inv) }}" class="btn-primary !py-1.5">Bayar</a>
    </div>
@endforeach

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach([
        ['Layanan aktif', $services->where('status', 'active')->count(), 'server'],
        ['Diproses', $services->whereIn('status', ['pending', 'provisioning'])->count(), 'clock'],
        ['Ditangguhkan', $services->where('status', 'suspended')->count(), 'shield'],
        ['Tiket terbuka', $openTickets, 'chat'],
    ] as [$label, $val, $icon])
        <div class="card p-5">
            <div class="flex items-center justify-between text-sm text-slate-500">{{ $label }} <x-ui-icon :name="$icon" class="h-5 w-5 text-brand-600"/></div>
            <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{{ $val }}</p>
        </div>
    @endforeach
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <h2 class="font-semibold">Layanan saya</h2>
            <a href="{{ route('products.index') }}" class="btn-primary !py-1.5">+ Order baru</a>
        </div>
        @forelse($services as $s)
            <a href="{{ route('services.show', $s) }}" class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50">
                <div>
                    <p class="font-medium text-slate-900 dark:text-white">{{ $s->product->name }} <span class="text-slate-400">#{{ $s->id }}</span></p>
                    <p class="text-sm text-slate-500">{{ $s->username ?? 'Menunggu aktivasi' }} · {{ $s->expires_at ? 'Berakhir '.$s->expires_at->translatedFormat('d M Y') : '-' }}</p>
                </div>
                <x-status-badge :status="$s->status" :label="$s->statusLabel()"/>
            </a>
        @empty
            <div class="px-5 py-12 text-center text-sm text-slate-500">Belum ada layanan. <a href="{{ route('products.index') }}" class="text-brand-600">Order sekarang</a>.</div>
        @endforelse
    </div>
    <div class="card">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-semibold">Pembayaran terakhir</h2></div>
        @forelse($recentInvoices as $inv)
            <a href="{{ route('invoices.show', $inv) }}" class="flex items-center justify-between border-b border-slate-100 px-5 py-3 text-sm last:border-0 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50">
                <div><p class="font-medium text-slate-900 dark:text-white">{{ $inv->number }}</p><p class="text-slate-500">{{ $inv->plan->product->name }}</p></div>
                <div class="text-right"><p><x-rupiah :value="$inv->total"/></p><x-status-badge :status="$inv->status" :label="$inv->statusLabel()"/></div>
            </a>
        @empty
            <div class="px-5 py-12 text-center text-sm text-slate-500">Belum ada transaksi.</div>
        @endforelse
    </div>
</div>
@endsection
