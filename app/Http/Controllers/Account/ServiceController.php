<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Jobs\ProvisionServiceJob;
use App\Models\AuditLog;
use App\Models\Service;
use Illuminate\Support\Str;
use App\Services\BillingService;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        return view('account.services.index', [
            'services' => $request->user()->services()->with('product', 'plan')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 404);

        return view('account.services.show', [
            'service' => $service->load('product', 'plan', 'node', 'invoices', 'remotePorts'),
            'plans' => $service->product->activePlans,
        ]);
    }

    public function updatePorts(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 404);
        abort_unless($service->product->type === 'vpn_remote', 404);

        $data = $request->validate([
            'ports' => ['required', 'array'],
            'ports.*.label' => ['nullable', 'string', 'max:60'],
            'ports.*.device' => ['nullable', 'in:router,olt,ont,other,none'],
            'ports.*.target_host' => ['nullable', 'string', 'max:45'],
            'ports.*.target_port' => ['required'],
            'ports.*.custom_port' => ['nullable', 'integer', 'between:1,65535'],
        ]);
        $deviceNames = ['router' => 'Winbox MikroTik', 'olt' => 'OLT', 'ont' => 'ONT', 'other' => 'Perangkat'];

        foreach ($service->remotePorts as $port) {
            $row = $data['ports'][$port->id] ?? null;
            if (! $row) {
                continue;
            }
            $device = $row['device'] ?? null;
            $host = trim((string) ($row['target_host'] ?? ''));
            if ($device === 'router') {
                $host = 'router';
            } elseif ($device === 'none') {
                $host = '';
            } elseif ($device !== null && $host === '') {
                return back()->withErrors(['ports' => 'Isi IP lokal '.($deviceNames[$device] ?? 'perangkat').' (mis. 192.168.1.10).'])->withInput();
            }
            if ($host !== '' && $host !== 'router' && ! $this->isPrivateIpv4($host)) {
                return back()->withErrors(['ports' => "IP {$host} harus IP lokal di jaringan Anda (mis. 192.168.x.x, 10.x.x.x, 172.16-31.x.x)."])->withInput();
            }
            $targetPort = $row['target_port'] === 'custom' ? (int) ($row['custom_port'] ?? 0) : (int) $row['target_port'];
            if ($targetPort < 1 || $targetPort > 65535) {
                return back()->withErrors(['ports' => 'Port tujuan harus 1 sampai 65535.'])->withInput();
            }
            $label = trim((string) ($row['label'] ?? '')) ?: ($deviceNames[$device] ?? $port->label);
            $port->update([
                'label' => $label,
                'target_host' => $host === '' ? null : $host,
                'target_port' => $targetPort,
            ]);
        }

        return redirect()->route('services.show', $service)->with('status', 'Tujuan remote disimpan. Script di bawah sudah diperbarui, tempel ulang ke router Anda.');
    }

    /** Beli port remote tambahan untuk layanan aktif (prorata sampai masa aktif berakhir). */
    public function addPorts(Request $request, Service $service, BillingService $billing)
    {
        abort_unless($service->user_id === $request->user()->id, 404);
        $data = $request->validate(['qty' => ['required', 'integer', 'between:1,9']]);

        $invoice = $billing->createAddonInvoice($request->user(), $service, (int) $data['qty']);

        return redirect()->route('invoices.show', $invoice);
    }

    /** Ganti password VPN (mis. bila password pernah tersebar). Akun di CHR ikut diperbarui. */
    public function resetSecret(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 404);
        abort_unless($service->username && $service->status === 'active', 422);

        $service->forceFill(['secret' => Str::password(20, symbols: false)])->save();
        AuditLog::record('service.secret_reset', $service);

        if (config('hynet.provisioning.driver') === 'routeros') {
            ProvisionServiceJob::dispatch($service->id, 'provision');
            $msg = 'Password VPN diganti. Tempel ulang script di bawah ke router Anda.';
        } else {
            $msg = 'Password VPN diganti. Admin akan memperbarui akun Anda di server, lalu tempel ulang script di bawah.';
        }

        return redirect()->route('services.show', $service)->with('status', $msg);
    }

    private function isPrivateIpv4(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE) === false;
    }

    public function renew(Request $request, Service $service, BillingService $billing)
    {
        abort_unless($service->user_id === $request->user()->id, 404);
        $data = $request->validate(['plan_id' => ['required', 'integer'], 'coupon' => ['nullable', 'string', 'max:40']]);
        $plan = Plan::where('product_id', $service->product_id)->where('is_active', true)->findOrFail($data['plan_id']);

        $invoice = $billing->createInvoice($request->user(), $plan, $data['coupon'] ?? null, $service);
        $billing->settleIfFree($invoice);

        return redirect()->route('invoices.show', $invoice);
    }
}
