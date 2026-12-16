<?php

namespace App\Http\Controllers;

use App\Payments\InvalidWebhookException;
use App\Payments\PaymentManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __invoke(string $gateway, Request $request, PaymentManager $payments, PaymentService $service)
    {
        try {
            $notification = $payments->gateway($gateway)->parseWebhook($request);
        } catch (InvalidWebhookException $e) {
            Log::warning("Webhook {$gateway} ditolak: ".$e->getMessage(), ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 401);
        }

        // Midtrans: verifikasi ulang status langsung ke API sebelum dipercaya
        if ($gateway === 'midtrans' && $notification->status === 'paid' && $notification->invoiceNumber) {
            $invoice = \App\Models\Invoice::where('number', $notification->invoiceNumber)->first();
            $confirmed = $invoice ? $payments->gateway('midtrans')->fetchStatus($invoice) : null;
            if ($confirmed) {
                $notification = $confirmed;
            }
        }

        $event = $service->handle($notification);

        return response()->json(['ok' => true, 'result' => $event->result]);
    }
}
