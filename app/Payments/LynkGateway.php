<?php

namespace App\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Lynk.id sebagai kasir. Pelanggan diarahkan ke tautan produk Lynk (diisi per paket di admin).
 * Webhook diverifikasi dengan header X-Lynk-Signature = sha256(amount + refId + message_id + merchant_key).
 *
 * Catatan: dokumentasi publik Lynk tidak menjamin ada nomor invoice Hynet di payload.
 * Sistem mencari nomor invoice (HYN-...) di seluruh isi payload; jika tidak ketemu,
 * event disimpan sebagai "unmatched" dan admin mencocokkan manual dari panel.
 */
class LynkGateway implements PaymentGateway
{
    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'lynk';
    }

    public function createPayment(Invoice $invoice): array
    {
        $url = $invoice->plan->lynk_url;
        if (! $url) {
            throw new \RuntimeException('Tautan Lynk.id untuk paket ini belum diisi oleh admin.');
        }

        return ['gateway_ref' => null, 'qr_string' => null, 'qr_url' => null, 'redirect_url' => $url, 'expires_at' => null];
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        $p = $request->json()->all();
        $key = $this->config['merchant_key'] ?? null;
        if (! $key) {
            throw new InvalidWebhookException('LYNK_MERCHANT_KEY belum diisi');
        }

        $amount = (string) (Arr::get($p, 'data.message_data.totals.grandTotal') ?? Arr::get($p, 'amount') ?? Arr::get($p, 'grandTotal', ''));
        $refId = (string) (Arr::get($p, 'data.message_data.refId') ?? Arr::get($p, 'refId', ''));
        $messageId = (string) (Arr::get($p, 'data.message_id') ?? Arr::get($p, 'message_id', ''));

        $expected = hash('sha256', $amount.$refId.$messageId.$key);
        $given = (string) $request->header('X-Lynk-Signature', '');
        if ($refId === '' || ! hash_equals($expected, $given)) {
            throw new InvalidWebhookException('Signature Lynk tidak valid');
        }

        preg_match('/HYN-\d{6}-[A-F0-9]{6}/', json_encode($p), $m);

        return new PaymentNotification(
            gateway: 'lynk',
            eventKey: $refId.':'.$messageId,
            invoiceNumber: $m[0] ?? null,
            status: PaymentNotification::PAID, // Lynk hanya mengirim transaksi sukses
            amount: (int) round((float) $amount),
            gatewayRef: $refId,
            raw: $p,
        );
    }

    public function fetchStatus(Invoice $invoice): ?PaymentNotification
    {
        return null; // Lynk tidak menyediakan API cek status
    }
}
