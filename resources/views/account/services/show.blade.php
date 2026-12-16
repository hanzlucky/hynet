@php($title = $service->product->name.' #'.$service->id)
@extends('layouts.account')
@section('content')
@php($cfg = $service->config ?? [])
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Informasi layanan</h2>
                <x-status-badge :status="$service->status" :label="$service->statusLabel()"/>
            </div>
            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Paket</dt><dd class="font-medium text-slate-900 dark:text-white">{{ $service->plan?->name ?? $service->product->name }}</dd></div>
                <div><dt class="text-slate-500">Status provisioning</dt><dd><x-status-badge :status="$service->provisioning_status"/></dd></div>
                <div><dt class="text-slate-500">Mulai</dt><dd class="font-medium text-slate-900 dark:text-white">{{ $service->starts_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Berakhir</dt><dd class="font-medium text-slate-900 dark:text-white">{{ $service->expires_at?->translatedFormat('d M Y H:i') ?? '-' }}
                    @if($service->daysLeft() !== null && $service->status === 'active')<span class="text-slate-500">({{ max(0, $service->daysLeft()) }} hari lagi)</span>@endif</dd></div>
            </dl>
            @if(in_array($service->provisioning_status, ['queued', 'manual']))
                <p class="mt-6 rounded-lg bg-brand-50 px-4 py-3 text-sm text-brand-800 dark:bg-brand-500/10 dark:text-brand-200">Layanan sedang disiapkan. Detail konfigurasi akan muncul di sini dan Anda akan menerima email saat siap.</p>
            @elseif($service->provisioning_status === 'error')
                <p class="mt-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-500/10 dark:text-red-200">Terjadi kendala saat aktivasi. Tim kami sudah diberi tahu; Anda juga bisa membuka tiket support.</p>
            @endif
        </div>

        @if($service->username && in_array($service->status, ['active', 'provisioning']))
            <div class="card p-6">
                <h2 class="text-lg font-semibold">Konfigurasi koneksi</h2>
                <dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @foreach(array_filter([
                        'Server' => $cfg['server'] ?? $service->node?->public_host,
                        'Username' => $service->username,
                        'Password' => $service->secret,
                        'IPsec secret (L2TP)' => $cfg['ipsec_secret'] ?? null,
                        'Protokol' => isset($cfg['protocols']) ? implode(', ', (array) $cfg['protocols']) : null,
                        'IP tunnel' => $service->ip_address,
                        'IP Public' => $service->ipAddress?->address,
                        'Port remote' => $cfg['remote_port'] ?? null,
                        'URL panel' => $cfg['panel_url'] ?? null,
                        'ACS URL (CWMP)' => $cfg['cwmp_url'] ?? null,
                    ]) as $k => $v)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-slate-500">{{ $k }}</dt>
                            <dd class="flex items-center gap-2 font-mono text-slate-900 dark:text-white">
                                @if($k === 'Password')
                                    <span class="blur-sm transition hover:blur-none">{{ $v }}</span>
                                @else
                                    <span>{{ $v }}</span>
                                @endif
                                <button type="button" class="btn-ghost !px-2 !py-1 text-xs" data-copy="{{ $v }}">Salin</button>
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @if(!empty($cfg['notes']))<p class="mt-4 whitespace-pre-line text-sm">{{ $cfg['notes'] }}</p>@endif
                <p class="mt-4 text-sm">Panduan pemasangan: <a class="text-brand-600 underline" href="{{ route('docs.show', 'vpn-remote-mikrotik') }}">Setup di MikroTik</a></p>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        @if($service->status !== 'terminated' && $plans->isNotEmpty())
            <form method="POST" action="{{ route('services.renew', $service) }}" class="card space-y-4 p-6">
                @csrf
                <h2 class="text-lg font-semibold">Perpanjang layanan</h2>
                <div class="space-y-2">
                    @foreach($plans as $p)
                        <label class="flex cursor-pointer items-center justify-between rounded-lg border border-slate-200 px-4 py-3 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:border-slate-700 dark:has-[:checked]:bg-brand-500/10">
                            <span class="flex items-center gap-2"><input type="radio" name="plan_id" value="{{ $p->id }}" @checked($p->id === $service->plan_id || $loop->first)> {{ $p->durationLabel() }}</span>
                            <span class="font-semibold"><x-rupiah :value="$p->price"/></span>
                        </label>
                    @endforeach
                </div>
                <input class="input" name="coupon" placeholder="Kode kupon (opsional)">
                <button class="btn-primary w-full">Buat invoice perpanjangan</button>
            </form>
        @endif
        <div class="card p-6">
            <h2 class="font-semibold">Riwayat invoice</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse($service->invoices->sortByDesc('id') as $inv)
                    <li class="flex justify-between"><a class="text-brand-600" href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a> <x-status-badge :status="$inv->status" :label="$inv->statusLabel()"/></li>
                @empty
                    <li class="text-slate-500">-</li>
                @endforelse
            </ul>
        </div>
        <a href="{{ route('tickets.create', ['service' => $service->id]) }}" class="btn-secondary w-full">Butuh bantuan? Buka tiket</a>
    </div>
</div>
@endsection
