<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $services = $user->services()->with('product', 'plan')->whereNot('status', 'terminated')->latest()->get();

        return view('account.dashboard', [
            'services' => $services,
            'expiring' => $services->filter(fn ($s) => $s->status === 'active' && $s->daysLeft() !== null && $s->daysLeft() <= 7),
            'unpaid' => $user->invoices()->with('plan.product')->where('status', 'unpaid')->where('due_at', '>', now())->latest()->get(),
            'recentInvoices' => $user->invoices()->with('plan.product')->latest()->limit(5)->get(),
            'openTickets' => $user->tickets()->whereNot('status', 'closed')->count(),
        ]);
    }
}
