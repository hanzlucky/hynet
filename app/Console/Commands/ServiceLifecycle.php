<?php

namespace App\Console\Commands;

use App\Jobs\ProvisionServiceJob;
use App\Models\Invoice;
use App\Models\Service;
use App\Notifications\ServiceExpiring;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hynet:lifecycle')]
#[Description('Kirim pengingat masa aktif, suspend layanan expired, hapus layanan lama, dan expire invoice')]
class ServiceLifecycle extends Command
{
    public function handle(): int
    {
        $cfg = config('hynet.lifecycle');

        // 1. Invoice yang lewat batas bayar
        $expired = Invoice::where('status', 'unpaid')->where('due_at', '<', now()->subMinutes(5))->update(['status' => 'expired']);

        // 2. Pengingat H-7 / H-3 / H-1
        $reminded = 0;
        Service::with('product', 'user')->where('status', 'active')->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(max($cfg['reminder_days'])))
            ->where('expires_at', '>', now())
            ->each(function (Service $s) use ($cfg, &$reminded) {
                $days = max(0, $s->daysLeft());
                foreach ($cfg['reminder_days'] as $d) {
                    if ($days <= $d && ($s->last_reminder_days === null || $s->last_reminder_days > $d)) {
                        $s->user->notify(new ServiceExpiring($s, max(1, $days)));
                        $s->forceFill(['last_reminder_days' => $d, 'last_reminder_at' => now()])->save();
                        $reminded++;
                        break;
                    }
                }
            });

        // 3. Suspend setelah masa tenggang
        $suspend = Service::where('status', 'active')->where('expires_at', '<', now()->subDays($cfg['grace_days']))->pluck('id');
        $suspend->each(fn ($id) => ProvisionServiceJob::dispatch($id, 'suspend'));

        // 4. Terminate layanan yang lama ditangguhkan
        $terminate = Service::where('status', 'suspended')->where('suspended_at', '<', now()->subDays($cfg['terminate_after_days']))->pluck('id');
        $terminate->each(fn ($id) => ProvisionServiceJob::dispatch($id, 'terminate'));

        $this->info("invoice expired: {$expired}, pengingat: {$reminded}, suspend: {$suspend->count()}, terminate: {$terminate->count()}");

        return self::SUCCESS;
    }
}
