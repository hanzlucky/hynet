<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Service;
use App\Services\BillingService;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        return view('account.services.index', [
            'services' => $request->user()->services()->with('product', 'plan')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Service $service)
    {
        abort_unless($service->user_id === $request->user()->id, 404);

        return view('account.services.show', [
            'service' => $service->load('product', 'plan', 'node', 'invoices'),
            'plans' => $service->product->activePlans,
        ]);
    }

    public function renew(Request $request, Service $service, BillingService $billing)
    {
        abort_unless($service->user_id === $request->user()->id, 404);
        $data = $request->validate(['plan_id' => ['required', 'integer'], 'coupon' => ['nullable', 'string', 'max:40']]);
        $plan = Plan::where('product_id', $service->product_id)->where('is_active', true)->findOrFail($data['plan_id']);

        $invoice = $billing->createInvoice($request->user(), $plan, $data['coupon'] ?? null, $service);

        return redirect()->route('invoices.show', $invoice);
    }
}
