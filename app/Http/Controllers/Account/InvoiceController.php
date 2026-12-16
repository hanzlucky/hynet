<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        return view('account.invoices.index', [
            'invoices' => $request->user()->invoices()->with('plan.product')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        return view('account.invoices.show', ['invoice' => $invoice->load('plan.product', 'service', 'coupon')]);
    }

    public function pay(Request $request, Invoice $invoice, BillingService $billing)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);
        if (! $invoice->isPayable()) {
            return back()->withErrors(['payment' => 'Invoice ini tidak bisa dibayar lagi. Silakan buat order baru.']);
        }

        try {
            $payload = $billing->preparePayment($invoice);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat pembayaran', ['invoice' => $invoice->number, 'error' => $e->getMessage()]);

            return back()->withErrors(['payment' => 'Pembayaran belum bisa dibuat. Coba lagi beberapa saat atau hubungi support.']);
        }

        if (! empty($payload['redirect_url'])) {
            return redirect()->away($payload['redirect_url']);
        }

        return redirect()->route('invoices.show', $invoice);
    }

    public function status(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        return response()->json(['status' => $invoice->status, 'paid' => $invoice->status === 'paid']);
    }
}
