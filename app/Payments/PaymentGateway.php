<?php

namespace App\Payments;

use App\Models\Invoice;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function name(): string;

    /**
     * Membuat tagihan di gateway. Mengembalikan data untuk ditampilkan:
     * ['qr_string' => ?, 'qr_url' => ?, 'redirect_url' => ?, 'expires_at' => ?, 'gateway_ref' => ?]
     */
    public function createPayment(Invoice $invoice): array;

    /** Memverifikasi signature webhook lalu menormalisasi isinya. */
    public function parseWebhook(Request $request): PaymentNotification;

    /** Cek status langsung ke gateway (server-to-server). Null jika tidak didukung. */
    public function fetchStatus(Invoice $invoice): ?PaymentNotification;
}
