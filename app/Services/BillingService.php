<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Service;
use App\Models\User;
use App\Payments\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(private readonly PaymentManager $payments) {}

    public function createInvoice(User $user, Plan $plan, ?string $couponCode = null, ?Service $renewing = null): Invoice
    {
        abort_unless($plan->is_active && $plan->product->is_active, 422, 'Paket tidak tersedia.');
        if ($renewing) {
            abort_unless($renewing->user_id === $user->id && $renewing->product_id === $plan->product_id, 403);
            abort_if($renewing->status === 'terminated', 422, 'Layanan sudah dihentikan, silakan order baru.');
            abort_if($plan->is_trial, 422, 'Paket trial tidak bisa dipakai untuk perpanjangan.');
        }
        if ($plan->is_trial) {
            if ($plan->product->trialUsedBy($user)) {
                throw ValidationException::withMessages(['plan' => 'Trial hanya bisa dipakai satu kali per akun.']);
            }
            if (blank($user->phone)) {
                throw ValidationException::withMessages(['plan' => 'Lengkapi nomor WhatsApp di profil sebelum memakai trial.']);
            }
        }

        // Perpanjangan ikut menagih port tambahan: jumlah port add-on x harga/port/bulan x durasi.
        $addonPorts = $renewing ? $renewing->extraPorts() : 0;
        $addonCost = $addonPorts * (int) $plan->product->addon_port_price * max(1, $plan->duration_months);

        return DB::transaction(function () use ($user, $plan, $couponCode, $renewing, $addonPorts, $addonCost) {
            $subtotal = $plan->price + $addonCost;
            $coupon = null;
            $discount = 0;

            if ($couponCode) {
                $coupon = Coupon::where('code', strtoupper(trim($couponCode)))->lockForUpdate()->first();
                if (! $coupon || ! $coupon->isUsableFor($subtotal)) {
                    throw ValidationException::withMessages(['coupon' => 'Kode kupon tidak valid atau sudah habis.']);
                }
                $discount = $coupon->discountFor($subtotal);
            }

            $total = max(0, $subtotal - $discount);
            abort_if($total > 0 && $total < 1000, 422, 'Total pembayaran minimal Rp1.000.');

            $invoice = Invoice::create([
                'number' => Invoice::generateNumber(),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'service_id' => $renewing?->id,
                'coupon_id' => $coupon?->id,
                'type' => $renewing ? 'renew' : 'new',
                'addon_ports' => $addonPorts,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'status' => 'unpaid',
                'gateway' => config('hynet.payment.default'),
                'due_at' => now()->addMinutes(config('hynet.payment.invoice_ttl_minutes')),
            ]);

            AuditLog::record('invoice.created', $invoice, ['total' => $total, 'coupon' => $coupon?->code]);

            return $invoice;
        });
    }

    /**
     * Harga port tambahan untuk layanan aktif, prorata sampai tanggal berakhir layanan
     * (per 30 hari, dibulatkan ke atas per Rp100, minimal Rp1.000).
     */
    public function addonQuote(Service $service, int $qty): array
    {
        $perPort = (int) $service->product->addon_port_price;
        $days = max(1, (int) round(now()->diffInHours($service->expires_at, false) / 24));
        $raw = $perPort * $qty * $days / 30;

        return [
            'per_port' => $perPort,
            'qty' => $qty,
            'days' => $days,
            'total' => max(1000, (int) (ceil($raw / 100) * 100)),
        ];
    }

    public function createAddonInvoice(User $user, Service $service, int $qty): Invoice
    {
        abort_unless($service->user_id === $user->id, 404);
        $service->loadMissing('product', 'plan');
        if (! $service->product->addon_port_price || $service->product->type !== 'vpn_remote') {
            throw ValidationException::withMessages(['qty' => 'Port tambahan tidak tersedia untuk layanan ini.']);
        }
        if ($service->status !== 'active' || ! $service->expires_at?->isFuture() || $service->plan?->is_trial) {
            throw ValidationException::withMessages(['qty' => 'Port tambahan hanya untuk layanan berbayar yang sedang aktif.']);
        }
        $max = (int) config('hynet.provisioning.max_remote_ports');
        if ($service->remotePorts()->count() + $qty > $max) {
            throw ValidationException::withMessages(['qty' => "Maksimal {$max} port per layanan."]);
        }

        $quote = $this->addonQuote($service, $qty);
        $invoice = Invoice::create([
            'number' => Invoice::generateNumber(),
            'user_id' => $user->id,
            'plan_id' => $service->plan_id,
            'service_id' => $service->id,
            'type' => 'addon',
            'addon_ports' => $qty,
            'subtotal' => $quote['total'],
            'discount' => 0,
            'total' => $quote['total'],
            'status' => 'unpaid',
            'gateway' => config('hynet.payment.default'),
            'due_at' => now()->addMinutes(config('hynet.payment.invoice_ttl_minutes')),
        ]);
        AuditLog::record('invoice.created', $invoice, ['total' => $quote['total'], 'addon_ports' => $qty, 'days' => $quote['days']]);

        return $invoice;
    }

    /** Invoice Rp0 (trial / kupon 100%) langsung lunas tanpa payment gateway. */
    public function settleIfFree(Invoice $invoice): bool
    {
        if ($invoice->total !== 0 || $invoice->status !== 'unpaid') {
            return false;
        }

        return app(PaymentService::class)->markPaid($invoice, 'free', 'free-'.$invoice->number);
    }

    /** Membuat (atau memakai ulang) tagihan QRIS / tautan bayar di gateway. */
    public function preparePayment(Invoice $invoice): array
    {
        $payload = $invoice->payment_payload;
        $stillValid = $payload && (! isset($payload['expires_at']) || now()->lt($payload['expires_at']));
        if ($stillValid) {
            return $payload;
        }

        $gateway = $this->payments->gateway($invoice->gateway);
        $payload = $gateway->createPayment($invoice->loadMissing('plan.product', 'user'));

        $invoice->forceFill([
            'payment_payload' => $payload,
            'gateway_ref' => $payload['gateway_ref'] ?? $invoice->gateway_ref,
            'due_at' => isset($payload['expires_at']) ? \Illuminate\Support\Carbon::parse($payload['expires_at']) : $invoice->due_at,
        ])->save();

        return $payload;
    }
}
