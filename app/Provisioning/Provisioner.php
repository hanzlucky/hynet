<?php

namespace App\Provisioning;

use App\Models\Service;

interface Provisioner
{
    public function provision(Service $service): void;

    public function suspend(Service $service): void;

    public function unsuspend(Service $service): void;

    public function terminate(Service $service): void;
}
