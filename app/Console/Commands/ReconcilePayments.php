<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Payments\PaymentManager;
use App\Services\PaymentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hynet:reconcile')]
#[Description('Cek ulang invoice belum lunas ke payment gateway (cadangan bila webhook hilang)')]
class ReconcilePayments extends Command
{
    public function handle(PaymentManager $payments, PaymentService $service): int
    {
        Invoice::where('status', 'unpaid')->where('gateway', 'midtrans')->whereNotNull('payment_payload')
            ->where('created_at', '>', now()->subDay())
            ->each(function (Invoice $invoice) use ($payments, $service) {
                $n = $payments->gateway('midtrans')->fetchStatus($invoice);
                if ($n && $n->status !== 'pending') {
                    $service->handle($n);
                    $this->line("{$invoice->number}: {$n->status}");
                }
            });

        return self::SUCCESS;
    }
}
