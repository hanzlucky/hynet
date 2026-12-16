<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Node extends Model
{
    protected $fillable = ['name', 'location', 'public_host', 'api_host', 'api_port', 'api_tls', 'api_username', 'api_password', 'routeros_version', 'vpn_pool_cidr', 'is_active'];

    protected $hidden = ['api_username', 'api_password'];

    protected function casts(): array
    {
        return [
            'api_username' => 'encrypted',
            'api_password' => 'encrypted',
            'api_tls' => 'boolean',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }
}
