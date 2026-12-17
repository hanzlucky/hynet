<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Service extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu',
        'provisioning' => 'Diproses',
        'active' => 'Aktif',
        'suspended' => 'Ditangguhkan',
        'terminated' => 'Dihentikan',
        'failed' => 'Gagal',
    ];

    protected $fillable = ['user_id', 'product_id', 'plan_id', 'node_id', 'label', 'status', 'provisioning_status', 'provisioning_error', 'username', 'secret', 'config', 'ip_address', 'starts_at', 'expires_at', 'suspended_at'];

    protected $hidden = ['secret', 'config'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'config' => 'encrypted:array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'suspended_at' => 'datetime',
            'last_reminder_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function ipAddress(): HasOne
    {
        return $this->hasOne(IpAddress::class);
    }

    public function remotePorts(): HasMany
    {
        return $this->hasMany(RemotePort::class)->orderBy('sort');
    }

    /** Jumlah port remote di luar port bawaan paket (dibeli sebagai add-on). */
    public function extraPorts(): int
    {
        return max(0, $this->remotePorts()->count() - count(config('hynet.provisioning.default_remote_ports')));
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at ? (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false) : null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
