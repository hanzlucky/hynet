<?php

namespace App\Provisioning;

use App\Models\Service;

/**
 * Mode manual: sistem menyiapkan username, password, IP tunnel, dan port remote.
 * Admin menjalankan "Script CHR" dari panel lalu menekan "Tandai aktif".
 */
class ManualProvisioner implements Provisioner
{
    public function provision(Service $service): void
    {
        Credentials::ensure($service);
        app(ResourceAllocator::class)->allocate($service);
        $service->update(['status' => 'provisioning', 'provisioning_status' => 'manual']);
    }

    public function suspend(Service $service): void
    {
        $service->update(['status' => 'suspended', 'suspended_at' => now(), 'provisioning_status' => 'manual']);
    }

    public function unsuspend(Service $service): void
    {
        $service->update(['status' => 'active', 'suspended_at' => null, 'provisioning_status' => 'manual']);
    }

    public function terminate(Service $service): void
    {
        $service->remotePorts()->delete();
        $service->update(['status' => 'terminated']);
    }
}
