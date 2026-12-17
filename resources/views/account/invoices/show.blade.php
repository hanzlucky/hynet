@php($title = 'Invoice '.$invoice->number)
@extends('layouts.account')
@section('content')
@php($pay = $invoice->payment_payload)
<div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-5" @if($invoice->status === 'unpaid' && $pay) data-poll-status="{{ route('invoices.status', $invoice) }}" @endif>
    <div class="card p-6 sm:p-8 lg:col-span-3">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-sm text-slate-500">Invoice</p>
                <h2 class="font-mono text-xl font-semibold">{{ $invoice->number }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $invoice->created_at->translatedFormat('d F Y H:i') }}</p>
            </div>
            <x-status-badge :status="$invoice->status" :label="$invoice->statusLabel()"/>
        </div>
        <div class="mt-8 space-y-3 text-sm">
            @if($invoice->type === 'addon')
                <div class="flex justify-between"><span>{{ $invoice->plan->product->name }} #{{ $invoice->service_id }} · {{ $invoice->addon_ports }} port remote tambahan (prorata)</span><x-rupiah :value="$invoice->subtotal"/></div>
            @else
                <div class="flex justify-between"><span>{{ $invoice->plan->product->name }} · {{ $invoice->plan->durationLabel() }} {{ $invoice->type === 'renew' ? '(perpanjangan)' : '' }}{{ $invoice->addon_ports ? ' + '.$invoice->addon_ports.' port tambahan' : '' }}</span><x-rupiah :value="$invoice->subtotal"/></div>
            @endif
            @if($invoice->discount)
                <div class="flex justify-between text-emerald-600"><span>Diskon {{ $invoice->coupon?->code }}</span><span>-<x-rupiah :value="$invoice->discount"/></span></div>
            @endif
            <div class="flex justify-between border-t border-slate-200 pt-3 text-base font-semibold text-slate-900 dark:border-slate-700 dark:text-white"><span>Total</span><x-rupiah :value="$invoice->total"/></div>
        </div>
        @if($invoice->paid_at)
            <p class="mt-6 text-sm text-slate-500">Dibayar {{ $invoice->paid_at->translatedFormat('d F Y H:i') }} melalui {{ ucfirst($invoice->gateway) }}.</p>
        @endif
        @if($invoice->service)
            <a href="{{ route('services.show', $invoice->service) }}" class="btn-secondary mt-6">Lihat layanan</a>
        @endif
    </div>

    <div class="card p-6 text-center lg:col-span-2">
        @if($invoice->status === 'paid')
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10"><x-ui-icon name="check" class="h-7 w-7"/></div>
            <h3 class="mt-4 font-semibold">Pembayaran diterima</h3>
            <p class="mt-1 text-sm text-slate-500">Layanan Anda sedang/sudah diaktifkan.</p>
        @elseif($invoice->isPayable())
            @if($pay && (!empty($pay['qr_string']) || !empty($pay['qr_url'])))
                <h3 class="font-semibold">Scan QRIS untuk membayar</h3>
                <div class="mx-auto mt-4 w-fit rounded-xl bg-white p-3">
                    @if(!empty($pay['qr_string']))
                        <canvas data-qr="{{ $pay['qr_string'] }}"></canvas>
                    @else
                        <img src="{{ $pay['qr_url'] }}" alt="QRIS" class="h-64 w-64">
                    @endif
                </div>
                <p class="mt-4 text-2xl font-bold text-slate-900 dark:text-white"><x-rupiah :value="$invoice->total"/></p>
                <p class="mt-1 text-sm text-slate-500">Berlaku sampai {{ $invoice->due_at?->translatedFormat('d M Y H:i') }}</p>
                <p class="mt-4 flex items-center justify-center gap-2 text-xs text-slate-500"><span class="h-2 w-2 animate-pulse rounded-full bg-brand-500"></span> Menunggu pembayaran, halaman diperbarui otomatis</p>
            @else
                <h3 class="font-semibold">Bayar invoice</h3>
                <p class="mt-1 text-sm text-slate-500">Batas pembayaran {{ $invoice->due_at?->translatedFormat('d M Y H:i') }}</p>
                <form method="POST" action="{{ route('invoices.pay', $invoice) }}" class="mt-6">
                    @csrf
                    <button class="btn-primary w-full py-3"><x-ui-icon name="qr" class="h-5 w-5"/> {{ $invoice->gateway === 'lynk' ? 'Lanjut ke pembayaran' : 'Bayar dengan QRIS' }}</button>
                </form>
                @if($invoice->gateway === 'lynk')
                    <p class="mt-3 text-xs text-slate-500">Cantumkan nomor invoice <span class="font-mono">{{ $invoice->number }}</span> di catatan pembayaran.</p>
                @endif
            @endif
        @else
            <h3 class="font-semibold">Invoice tidak aktif</h3>
            <p class="mt-1 text-sm text-slate-500">Invoice ini sudah {{ strtolower($invoice->statusLabel()) }}. Silakan buat order baru.</p>
            <a href="{{ route('products.index') }}" class="btn-primary mt-4">Order lagi</a>
        @endif
    </div>
</div>
@endsection
