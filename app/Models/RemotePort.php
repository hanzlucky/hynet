<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemotePort extends Model
{
    protected $fillable = ['service_id', 'node_id', 'public_port', 'label', 'target_host', 'target_port', 'sort'];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function targetsRouter(): bool
    {
        return $this->target_host === 'router';
    }

    public function isConfigured(): bool
    {
        return filled($this->target_host);
    }
}
