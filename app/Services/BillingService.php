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
            $used = Invoice::where('user_id', $user->id)
                ->whereHas('plan', fn ($q) => $q->where('product_id', $plan->product_id)->where('is_trial', true))
                ->whereIn('status', ['unpaid', 'paid'])->exists();
            if ($used) {
                throw ValidationException::withMessages(['plan' => 'Trial hanya bisa dipakai satu kali per akun.']);
            }
            if (blank($user->phone)) {
                throw ValidationException::withMessages(['plan' => 'Lengkapi nomor WhatsApp di profil sebelum memakai trial.']);
            }
        }

        return DB::transaction(function () use ($user, $plan, $couponCode, $renewing) {
            $subtotal = $plan->price;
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
