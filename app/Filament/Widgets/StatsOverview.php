<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Service;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $rp = fn ($v) => 'Rp'.number_format((int) $v, 0, ',', '.');

        return [
            Stat::make('Layanan aktif', Service::where('status', 'active')->count()),
            Stat::make('Perlu tindakan', Service::whereIn('provisioning_status', ['manual', 'error'])->count())->description('Provisioning manual / error')->color('warning'),
            Stat::make('Pendapatan bulan ini', $rp(Invoice::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('total'))),
            Stat::make('Tiket terbuka', Ticket::whereIn('status', ['open', 'customer_reply'])->count()),
        ];
    }
}
