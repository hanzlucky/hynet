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
                <h2 class="text-lg font-semibold">Informasi koneksi</h2>
                <dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                    @foreach(array_filter([
                        'Server' => \App\Provisioning\ScriptBuilder::server($service),
                        'Username' => $service->username,
                        'Password' => $service->secret,
                        'IPsec secret (L2TP)' => \App\Provisioning\ScriptBuilder::ipsecSecret($service),
                        'IP tunnel Anda' => $service->ip_address,
                        'IP Public' => $service->ipAddress?->address,
                        'URL panel' => $cfg['panel_url'] ?? null,
                        'ACS URL (CWMP)' => $cfg['cwmp_url'] ?? null,
                    ]) as $k => $v)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-slate-500">{{ $k }}</dt>
                            <dd class="flex items-center gap-2 font-mono text-slate-900 dark:text-white">
                                <span class="{{ in_array($k, ['Password', 'IPsec secret (L2TP)']) ? 'blur-sm transition hover:blur-none' : '' }}">{{ $v }}</span>
                                <button type="button" class="btn-ghost !px-2 !py-1 text-xs" data-copy="{{ $v }}">Salin</button>
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @if(!empty($cfg['notes']))<p class="mt-4 whitespace-pre-line text-sm">{{ $cfg['notes'] }}</p>@endif
                @if($service->status === 'active' && $service->remotePorts->isNotEmpty())
                    <form method="POST" action="{{ route('services.reset-secret', $service) }}" class="mt-4" onsubmit="return confirm('Ganti password VPN? Router yang memakai password lama akan terputus sampai script baru ditempel.')">
                        @csrf
                        <button class="btn-ghost !px-0 text-xs text-slate-500 hover:text-brand-600">Ganti password VPN</button>
                    </form>
                @endif
            </div>

            @if($service->remotePorts->isNotEmpty())
                <div class="card p-6">
                    <h2 class="text-lg font-semibold">Alamat remote</h2>
                    <p class="mt-1 text-sm text-slate-500">Buka alamat ini dari mana saja setelah script di bawah dipasang dan tunnel tersambung.</p>
                    <div class="mt-4 overflow-x-auto">
                        <table class="table-x">
                            <thead><tr><th>Perangkat</th><th>Alamat akses</th><th>Tujuan di jaringan Anda</th></tr></thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach(\App\Provisioning\ScriptBuilder::accessList($service) as $a)
                                <tr class="{{ $a['ready'] ? '' : 'opacity-60' }}">
                                    <td class="font-medium text-slate-900 dark:text-white">{{ $a['label'] }}</td>
                                    <td class="font-mono">{{ $a['address'] }} <button type="button" class="btn-ghost !px-2 !py-1 text-xs" data-copy="{{ $a['address'] }}">Salin</button></td>
                                    <td>{{ $a['target'] }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <details class="mt-6 rounded-xl border border-slate-200 p-4 dark:border-slate-700" @if($service->remotePorts->contains(fn ($p) => ! $p->isConfigured())) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold text-slate-900 dark:text-white">Ganti tujuan remote (Winbox / OLT / ONT)</summary>
                        <p class="mt-2 text-sm text-slate-500">Bawaannya ke Winbox router Anda (<code>router</code> port 8291). Untuk OLT/ONT, isi IP lokal perangkat (mis. 192.168.1.10) dan port web-nya: 80, 443, atau 8080. Setelah disimpan, tempel ulang script di bawah. Alamat remote Anda tidak berubah.</p>
                        <form method="POST" action="{{ route('services.ports', $service) }}" class="mt-4 space-y-3">
                            @csrf @method('PUT')
                            <datalist id="hynet-targets"><option value="router">Router MikroTik ini</option></datalist>
                            <datalist id="hynet-ports"><option value="8291">Winbox</option><option value="80">Web HTTP (OLT/ONT)</option><option value="443">Web HTTPS</option><option value="8080">Web 8080</option></datalist>
                            @foreach($service->remotePorts as $p)
                                <div class="grid gap-2 sm:grid-cols-12 sm:items-center">
                                    <input class="input sm:col-span-4" name="ports[{{ $p->id }}][label]" value="{{ old("ports.$p->id.label", $p->label) }}" maxlength="60">
                                    <input class="input font-mono sm:col-span-5" name="ports[{{ $p->id }}][target_host]" value="{{ old("ports.$p->id.target_host", $p->target_host) }}" placeholder="192.168.1.10 atau router" list="hynet-targets">
                                    <input class="input font-mono sm:col-span-2" type="number" min="1" max="65535" list="hynet-ports" name="ports[{{ $p->id }}][target_port]" value="{{ old("ports.$p->id.target_port", $p->target_port) }}">
                                    <span class="text-xs text-slate-500 sm:col-span-1">:{{ $p->public_port }}</span>
                                </div>
                            @endforeach
                            <button class="btn-primary">Simpan & perbarui script</button>
                        </form>
                    </details>
                </div>
            @endif

            <div class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Script untuk router MikroTik Anda</h2>
                    <div class="flex gap-1" role="tablist">
                        <button type="button" class="script-tab btn bg-brand-600 !py-1.5 text-white" data-target="script-l2tp">L2TP/IPsec</button>
                        <button type="button" class="script-tab btn-secondary !py-1.5" data-target="script-sstp">SSTP</button>
                    </div>
                </div>
                <p class="mt-1 text-sm text-slate-500">Buka Winbox → New Terminal → tempel → Enter. Pilih SSTP jika jaringan Anda memblokir L2TP/IPsec. Berlaku untuk RouterOS v6 dan v7.</p>
                @foreach(['l2tp', 'sstp'] as $proto)
                    @php($script = \App\Provisioning\ScriptBuilder::customer($service, $proto))
                    <div id="script-{{ $proto }}" class="script-panel mt-4 {{ $proto === 'l2tp' ? '' : 'hidden' }}">
                        <div class="relative">
                            <pre class="max-h-96 overflow-auto rounded-xl bg-slate-900 p-4 font-mono text-xs leading-6 text-slate-100 dark:bg-black">{{ $script }}</pre>
                            <button type="button" class="btn absolute right-3 top-3 bg-white/10 !px-3 !py-1 text-xs text-white hover:bg-white/20" data-copy="{{ $script }}">Salin script</button>
                        </div>
                    </div>
                @endforeach
                <ul class="mt-4 list-disc space-y-1 pl-5 text-xs text-slate-500">
                    <li>Cek tunnel: <code>/interface print where name=hynet-remote</code>. Status <strong>R</strong> berarti tersambung.</li>
                    <li>Jika firewall input Anda memblokir Winbox dari luar, izinkan port 8291 dari interface <code>hynet-remote</code>.</li>
                    <li>Script tidak mengubah default route atau internet Anda.</li>
                </ul>
                <script>
                    document.querySelectorAll('.script-tab').forEach(b => b.addEventListener('click', () => {
                        document.querySelectorAll('.script-panel').forEach(p => p.classList.add('hidden'));
                        document.querySelectorAll('.script-tab').forEach(t => { t.classList.remove('bg-brand-600', 'text-white'); t.classList.add('btn-secondary'); });
                        document.getElementById(b.dataset.target).classList.remove('hidden');
                        b.classList.remove('btn-secondary'); b.classList.add('bg-brand-600', 'text-white');
                    }));
                </script>
            </div>
        @elseif($service->status === 'suspended')
            <div class="card border-red-200 p-6 dark:border-red-500/30">
                <h2 class="text-lg font-semibold">Layanan diisolir</h2>
                <p class="mt-2 text-sm">Masa aktif habis sehingga akses remote dihentikan sementara. Perpanjang layanan dan akses akan aktif kembali otomatis setelah pembayaran diterima. Script di router tidak perlu diubah.</p>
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
                @if(($extra = $service->extraPorts()) && $service->product->addon_port_price)
                    <p class="text-xs text-slate-500">Termasuk {{ $extra }} port tambahan × <x-rupiah :value="$service->product->addon_port_price"/>/bulan, ditambahkan otomatis di invoice.</p>
                @endif
                <input class="input" name="coupon" placeholder="Kode kupon (opsional)">
                <button class="btn-primary w-full">Buat invoice perpanjangan</button>
            </form>
        @endif
        @if($service->product->type === 'vpn_remote' && $service->product->addon_port_price && $service->status === 'active' && ! $service->plan?->is_trial && $service->expires_at?->isFuture())
            @php($maxPorts = (int) config('hynet.provisioning.max_remote_ports'))
            @php($left = max(0, $maxPorts - $service->remotePorts->count()))
            <form method="POST" action="{{ route('services.add-ports', $service) }}" class="card space-y-4 p-6">
                @csrf
                <div>
                    <h2 class="text-lg font-semibold">Tambah port remote</h2>
                    <p class="mt-1 text-sm text-slate-500">Remote perangkat lain (OLT, ONT, CCTV) tanpa langganan baru. <x-rupiah :value="$service->product->addon_port_price"/>/port/bulan, dibayar prorata sampai {{ $service->expires_at->translatedFormat('d M Y') }}.</p>
                </div>
                @if($left > 0)
                    <select name="qty" class="input">
                        @foreach(range(1, min(5, $left)) as $n)
                            @php($q = app(\App\Services\BillingService::class)->addonQuote($service, $n))
                            <option value="{{ $n }}">{{ $n }} port · Rp{{ number_format($q['total'], 0, ',', '.') }} ({{ $q['days'] }} hari)</option>
                        @endforeach
                    </select>
                    @error('qty')<p class="error">{{ $message }}</p>@enderror
                    <button class="btn-secondary w-full">Buat invoice port tambahan</button>
                    <p class="text-xs text-slate-500">Setelah lunas, port baru muncul di tabel Alamat remote. Atur tujuannya lalu tempel ulang script.</p>
                @else
                    <p class="text-sm text-slate-500">Sudah mencapai batas {{ $maxPorts }} port per layanan.</p>
                @endif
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
