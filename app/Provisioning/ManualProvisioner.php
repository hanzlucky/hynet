<?php

namespace App\Provisioning;

use App\Models\Service;

/**
 * Mode manual: sistem menyiapkan username & password, admin menyelesaikan
 * konfigurasi di CHR / server lalu menandai layanan aktif dari panel admin.
 * Dipakai sampai otomatisasi CHR disetujui.
 */
class ManualProvisioner implements Provisioner
{
    public function provision(Service $service): void
    {
        Credentials::ensure($service);
        $service->update(['status' => 'provisioning', 'provisioning_status' => 'manual']);
    }

    public function suspend(Service $service): void
    {
        $service->update(['status' => 'suspended', 'suspended_at' => now()]);
    }

    public function unsuspend(Service $service): void
    {
        $service->update(['status' => 'active', 'suspended_at' => null]);
    }

    public function terminate(Service $service): void
    {
        $service->update(['status' => 'terminated']);
    }
}
