<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\BillingService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function create(Plan $plan)
    {
        abort_unless($plan->is_active && $plan->product->is_active, 404);

        return view('account.order', ['plan' => $plan->load('product'), 'plans' => $plan->product->activePlans]);
    }

    public function store(Request $request, Plan $plan, BillingService $billing)
    {
        $data = $request->validate([
            'coupon' => ['nullable', 'string', 'max:40'],
            'agree' => ['accepted'],
        ], ['agree.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.']);

        $invoice = $billing->createInvoice($request->user(), $plan, $data['coupon'] ?? null);
        $billing->settleIfFree($invoice);

        return redirect()->route('invoices.show', $invoice);
    }
}
