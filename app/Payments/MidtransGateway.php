<?php

namespace App\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Midtrans Core API, metode QRIS dinamis.
 * Dok: https://docs.midtrans.com/reference/qris
 */
class MidtransGateway implements PaymentGateway
{
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'midtrans';
    }

    private function baseUrl(): string
    {
        return $this->config['is_production'] ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private function http()
    {
        if (empty($this->config['server_key'])) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env');
        }

        return Http::withBasicAuth($this->config['server_key'], '')
            ->acceptJson()->asJson()->timeout(20)->retry(2, 500, throw: false);
    }

    public function createPayment(Invoice $invoice): array
    {
        $ttl = config('hynet.payment.invoice_ttl_minutes');
        $res = $this->http()->post($this->baseUrl().'/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $invoice->number, 'gross_amount' => $invoice->total],
            'item_details' => [[
                'id' => 'plan-'.$invoice->plan_id,
                'price' => $invoice->total,
                'quantity' => 1,
                'name' => mb_substr($invoice->plan->product->name.' '.$invoice->plan->durationLabel(), 0, 50),
            ]],
            'customer_details' => ['first_name' => $invoice->user->name, 'email' => $invoice->user->email],
            'qris' => ['acquirer' => $this->config['qris_acquirer']],
            'custom_expiry' => ['expiry_duration' => $ttl, 'unit' => 'minute'],
        ]);

        $body = $res->json() ?? [];
        if (! $res->successful() || ! in_array($body['status_code'] ?? '', ['201', '200'], true)) {
            throw new \RuntimeException('Midtrans menolak permintaan: '.($body['status_message'] ?? $res->status()));
        }

        $qrUrl = collect($body['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        return [
            'gateway_ref' => $body['transaction_id'] ?? null,
            'qr_string' => $body['qr_string'] ?? null,
            'qr_url' => $qrUrl,
            'redirect_url' => null,
            'expires_at' => $body['expiry_time'] ?? now()->addMinutes($ttl)->toDateTimeString(),
        ];
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        $p = $request->json()->all();
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $k) {
            if (! isset($p[$k])) {
                throw new InvalidWebhookException("Field {$k} tidak ada");
            }
        }

        $expected = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].$this->config['server_key']);
        if (! hash_equals($expected, (string) $p['signature_key'])) {
            throw new InvalidWebhookException('Signature Midtrans tidak valid');
        }

        return $this->normalize($p);
    }

    public function fetchStatus(Invoice $invoice): ?PaymentNotification
    {
        $res = $this->http()->get($this->baseUrl().'/v2/'.urlencode($invoice->number).'/status');
        if (! $res->successful() || ! isset($res->json()['transaction_status'])) {
            return null;
        }

        return $this->normalize($res->json());
    }

    private function normalize(array $p): PaymentNotification
    {
        $status = match ($p['transaction_status']) {
            'settlement', 'capture' => ($p['fraud_status'] ?? 'accept') === 'accept' ? PaymentNotification::PAID : PaymentNotification::PENDING,
            'pending' => PaymentNotification::PENDING,
            'expire' => PaymentNotification::EXPIRED,
            'refund', 'partial_refund' => PaymentNotification::REFUNDED,
            default => PaymentNotification::FAILED, // deny, cancel, failure
        };

        return new PaymentNotification(
            gateway: 'midtrans',
            eventKey: ($p['transaction_id'] ?? $p['order_id']).':'.$p['transaction_status'],
            invoiceNumber: $p['order_id'],
            status: $status,
            amount: isset($p['gross_amount']) ? (int) round((float) $p['gross_amount']) : null,
            gatewayRef: $p['transaction_id'] ?? null,
            raw: $p,
        );
    }
}
