<?php

namespace App\Services;

use App\Jobs\ProvisionServiceJob;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PaymentEvent;
use App\Models\Service;
use App\Notifications\InvoicePaid;
use App\Payments\PaymentNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk menandai invoice lunas.
 * Idempotent: event yang sama (gateway + event_key) hanya diproses sekali,
 * dan invoice dikunci (row lock) sehingga webhook ganda tidak membuat layanan ganda.
 */
class PaymentService
{
    public function handle(PaymentNotification $n): PaymentEvent
    {
        try {
            $event = PaymentEvent::create([
                'gateway' => $n->gateway,
                'event_key' => $n->eventKey,
                'status' => $n->status,
                'amount' => $n->amount,
                'payload' => $n->raw,
            ]);
        } catch (UniqueConstraintViolationException) {
            return PaymentEvent::where('gateway', $n->gateway)->where('event_key', $n->eventKey)->first();
        }

        $invoice = $n->invoiceNumber ? Invoice::where('number', $n->invoiceNumber)->first() : null;
        if (! $invoice) {
            $event->update(['result' => 'ignored', 'note' => 'Invoice tidak ditemukan, perlu dicocokkan manual']);

            return $event;
        }
        $event->update(['invoice_id' => $invoice->id]);

        if ($n->status !== PaymentNotification::PAID) {
            if ($n->status === PaymentNotification::EXPIRED && $invoice->status === 'unpaid') {
                $invoice->update(['status' => 'expired']);
            }
            $event->update(['result' => 'applied', 'note' => 'Status '.$n->status]);

            return $event;
        }

        if ($n->amount !== null && $n->amount !== $invoice->total) {
            $event->update(['result' => 'rejected', 'note' => "Nominal {$n->amount} tidak sama dengan total {$invoice->total}"]);

            return $event;
        }

        $applied = $this->markPaid($invoice, $n->gateway, $n->gatewayRef);
        $event->update(['result' => $applied ? 'applied' : 'ignored', 'note' => $applied ? null : 'Invoice sudah lunas sebelumnya']);

        return $event;
    }

    /** Mengembalikan true jika invoice baru saja ditandai lunas oleh panggilan ini. */
    public function markPaid(Invoice $invoice, string $gateway, ?string $ref = null): bool
    {
        $service = DB::transaction(function () use ($invoice, $gateway, $ref) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if (! in_array($locked->status, ['unpaid', 'expired'], true)) {
                return null; // sudah diproses
            }

            $locked->update(['status' => 'paid', 'paid_at' => now(), 'gateway' => $gateway, 'gateway_ref' => $ref ?? $locked->gateway_ref]);
            $locked->coupon?->increment('used_count');

            $plan = $locked->plan;
            if ($locked->type === 'renew' && $locked->service) {
                $service = Service::whereKey($locked->service_id)->lockForUpdate()->first();
                $base = $service->expires_at && $service->expires_at->isFuture() ? $service->expires_at : now();
                $service->update([
                    'plan_id' => $plan->id,
                    'expires_at' => $base->copy()->addMonthsNoOverflow($plan->duration_months),
                    'last_reminder_days' => null,
                ]);
            } else {
                $service = Service::create([
                    'user_id' => $locked->user_id,
                    'product_id' => $plan->product_id,
                    'plan_id' => $plan->id,
                    'status' => 'provisioning',
                    'provisioning_status' => 'queued',
                    'starts_at' => now(),
                    'expires_at' => now()->addMonthsNoOverflow($plan->duration_months),
                ]);
                $locked->update(['service_id' => $service->id]);
            }

            AuditLog::record('invoice.paid', $locked, ['gateway' => $gateway, 'ref' => $ref]);

            return $service;
        });

        if (! $service) {
            return false;
        }

        $action = $invoice->fresh()->type === 'renew' && $service->status === 'suspended' ? 'unsuspend' : ($service->provisioning_status === 'done' ? 'none' : 'provision');
        if ($action !== 'none') {
            ProvisionServiceJob::dispatch($service->id, $action);
        }
        $invoice->user->notify(new InvoicePaid($invoice->fresh()));

        return true;
    }
}
