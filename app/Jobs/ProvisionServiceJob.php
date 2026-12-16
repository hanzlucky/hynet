<?php

namespace App\Jobs;

use App\Models\AuditLog;
use App\Models\Service;
use App\Notifications\ServiceStatusChanged;
use App\Provisioning\ManualProvisioner;
use App\Provisioning\Provisioner;
use App\Provisioning\RouterOsProvisioner;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProvisionServiceJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 600];

    public function __construct(public int $serviceId, public string $action = 'provision') {}

    public function uniqueId(): string
    {
        return $this->serviceId.':'.$this->action;
    }

    public static function provisioner(): Provisioner
    {
        return config('hynet.provisioning.driver') === 'routeros' ? app(RouterOsProvisioner::class) : app(ManualProvisioner::class);
    }

    public function handle(): void
    {
        $service = Service::with('product', 'node', 'user')->findOrFail($this->serviceId);
        $before = $service->status;

        match ($this->action) {
            'provision' => self::provisioner()->provision($service),
            'suspend' => self::provisioner()->suspend($service),
            'unsuspend' => self::provisioner()->unsuspend($service),
            'terminate' => self::provisioner()->terminate($service),
        };

        $service->refresh();
        AuditLog::record('service.'.$this->action, $service, ['from' => $before, 'to' => $service->status]);
        if ($before !== $service->status) {
            $service->user->notify(new ServiceStatusChanged($service));
        }
    }

    public function failed(Throwable $e): void
    {
        Service::whereKey($this->serviceId)->update([
            'provisioning_status' => 'error',
            'provisioning_error' => mb_substr($e->getMessage(), 0, 1000),
        ]);
    }
}
