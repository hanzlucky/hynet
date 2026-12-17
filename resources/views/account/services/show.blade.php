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

                    <details class="mt-6 rounded-xl border border-slate-200 p-4 dark:border-slate-700" open>
                        <summary class="cursor-pointer text-sm font-semibold text-slate-900 dark:text-white">Atur tujuan remote (Winbox / OLT / ONT)</summary>
                        <p class="mt-2 text-sm text-slate-500">Pilih perangkat yang mau diremote. Untuk OLT/ONT, isi IP lokalnya di jaringan Anda (yang biasa Anda buka dari laptop di kantor, mis. <code>192.168.1.1</code>). Setelah disimpan, <strong>tempel ulang script</strong> di bawah ke MikroTik Anda.</p>
                        @error('ports')<p class="error mt-3">{{ $message }}</p>@enderror
                        <form method="POST" action="{{ route('services.ports', $service) }}" class="mt-4 space-y-4">
                            @csrf @method('PUT')
                            @foreach($service->remotePorts as $p)
                                @php($dev = old("ports.$p->id.device", $p->targetsRouter() ? 'router' : ($p->target_host ? (str_contains(strtolower($p->label), 'olt') ? 'olt' : (str_contains(strtolower($p->label), 'ont') ? 'ont' : 'other')) : 'none')))
                                @php($tp = (string) old("ports.$p->id.target_port", $p->target_port))
                                @php($preset = in_array($tp, ['8291', '80', '443', '8080'], true))
                                <div class="remote-row space-y-3 rounded-lg bg-slate-50 p-4 dark:bg-slate-800/50" data-host="{{ \App\Provisioning\ScriptBuilder::remoteHost($service) }}:{{ $p->public_port }}">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="label">Perangkat</label>
                                            <select class="input js-device" name="ports[{{ $p->id }}][device]">
                                                <option value="router" @selected($dev === 'router')>Router MikroTik (Winbox)</option>
                                                <option value="olt" @selected($dev === 'olt')>OLT</option>
                                                <option value="ont" @selected($dev === 'ont')>ONT / modem</option>
                                                <option value="other" @selected($dev === 'other')>Perangkat lain (CCTV, server, dll.)</option>
                                                <option value="none" @selected($dev === 'none')>Belum dipakai</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="label">Nama (opsional)</label>
                                            <input class="input" name="ports[{{ $p->id }}][label]" value="{{ old("ports.$p->id.label", $p->label) }}" maxlength="60" placeholder="mis. OLT ZTE Kantor">
                                        </div>
                                        <div class="js-ip-wrap">
                                            <label class="label">IP lokal perangkat</label>
                                            <input class="input font-mono" name="ports[{{ $p->id }}][target_host]" value="{{ $p->targetsRouter() ? '' : old("ports.$p->id.target_host", $p->target_host) }}" placeholder="192.168.1.10" inputmode="decimal">
                                            <p class="mt-1 text-xs text-slate-500">Harus bisa di-ping dari MikroTik Anda.</p>
                                        </div>
                                        <div>
                                            <label class="label">Port tujuan</label>
                                            <div class="flex gap-2">
                                                <select class="input js-port" name="ports[{{ $p->id }}][target_port]">
                                                    <option value="8291" @selected($tp === '8291')>8291 · Winbox</option>
                                                    <option value="80" @selected($tp === '80')>80 · Web HTTP</option>
                                                    <option value="443" @selected($tp === '443')>443 · Web HTTPS</option>
                                                    <option value="8080" @selected($tp === '8080')>8080 · Web HTTP</option>
                                                    <option value="custom" @selected(! $preset)>Lainnya…</option>
                                                </select>
                                                <input class="input js-custom w-28 font-mono" type="number" min="1" max="65535" name="ports[{{ $p->id }}][custom_port]" value="{{ $preset ? '' : $tp }}" placeholder="port">
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-500">Alamat akses: <span class="js-preview font-mono text-slate-900 dark:text-white"></span></p>
                                </div>
                            @endforeach
                            <button class="btn-primary">Simpan & perbarui script</button>
                        </form>
                        <script>
                            document.querySelectorAll('.remote-row').forEach(row => {
                                const dev = row.querySelector('.js-device'), port = row.querySelector('.js-port'),
                                      custom = row.querySelector('.js-custom'), ipWrap = row.querySelector('.js-ip-wrap'),
                                      preview = row.querySelector('.js-preview'), host = row.dataset.host;
                                const sync = (changedDevice) => {
                                    const d = dev.value;
                                    ipWrap.classList.toggle('hidden', d === 'router' || d === 'none');
                                    const names = {router: 'Winbox MikroTik', olt: 'OLT', ont: 'ONT', other: 'Perangkat', none: ''};
                                    const label = row.querySelector('input[name$="[label]"]');
                                    if (changedDevice && (label.value === '' || Object.values(names).includes(label.value) || label.value.startsWith('Port tambahan'))) label.value = names[d];
                                    if (changedDevice && d === 'router') port.value = '8291';
                                    if (changedDevice && (d === 'olt' || d === 'ont') && port.value === '8291') port.value = '80';
                                    custom.classList.toggle('hidden', port.value !== 'custom');
                                    const p = port.value === 'custom' ? custom.value : port.value;
                                    preview.textContent = d === 'none' ? '-' : (p === '8291' ? host + '  (buka di Winbox)' : (['443', '8443'].includes(p) ? 'https://' : 'http://') + host);
                                };
                                dev.addEventListener('change', () => sync(true));
                                port.addEventListener('change', () => sync(false));
                                custom.addEventListener('input', () => sync(false));
                                sync(false);
                            });
                        </script>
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
