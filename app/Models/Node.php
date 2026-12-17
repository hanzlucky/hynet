<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Node extends Model
{
    protected $fillable = ['name', 'location', 'public_host', 'remote_host', 'public_ip', 'vpn_local_address', 'ipsec_secret', 'port_range_start', 'port_range_end', 'api_host', 'api_port', 'api_tls', 'api_username', 'api_password', 'routeros_version', 'vpn_pool_cidr', 'is_active'];

    protected $hidden = ['api_username', 'api_password', 'ipsec_secret'];

    protected function casts(): array
    {
        return [
            'api_username' => 'encrypted',
            'api_password' => 'encrypted',
            'ipsec_secret' => 'encrypted',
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
