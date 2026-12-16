<?php

namespace App\Provisioning;

use App\Models\Service;
use Illuminate\Support\Str;

class Credentials
{
    public static function ensure(Service $service): void
    {
        if ($service->username && $service->secret) {
            return;
        }

        $prefix = config('hynet.provisioning.username_prefix');
        $service->forceFill([
            'username' => $service->username ?: sprintf('%s%05d%s', $prefix, $service->id, Str::lower(Str::random(3))),
            'secret' => $service->secret ?: Str::password(20, symbols: false),
        ])->save();
    }
}
