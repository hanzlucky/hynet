<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\BillingService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function create(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active && $plan->product->is_active, 404);

        if ($plan->is_trial && $plan->product->trialUsedBy($request->user())) {
            $first = $plan->product->activePlans->first();

            return redirect()->to($first ? route('order.create', $first) : route('dashboard'))
                ->with('status', 'Trial gratis '.$plan->product->name.' sudah pernah Anda pakai. Silakan pilih paket berlangganan.');
        }

        return view('account.order', ['plan' => $plan->load('product'), 'plans' => $plan->product->activePlans]);
    }

    public function store(Request $request, Plan $plan, BillingService $billing)
    {
        $needPhone = $plan->is_trial && blank($request->user()->phone);
        $data = $request->validate([
            'coupon' => ['nullable', 'string', 'max:40'],
            'agree' => ['accepted'],
            'phone' => [$needPhone ? 'required' : 'nullable', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
        ], ['agree.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.', 'phone.required' => 'Isi nomor WhatsApp untuk memakai trial.', 'phone.regex' => 'Nomor WhatsApp tidak valid.']);

        // Trial: nomor WhatsApp bisa langsung diisi di form order, tidak perlu bolak-balik ke profil.
        if ($needPhone) {
            $request->user()->forceFill(['phone' => $data['phone']])->save();
        }

        $invoice = $billing->createInvoice($request->user(), $plan, $data['coupon'] ?? null);
        $billing->settleIfFree($invoice);

        return redirect()->route('invoices.show', $invoice);
    }
}
