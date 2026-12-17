<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public const STATUSES = [
        'unpaid' => 'Belum dibayar',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'refunded' => 'Dikembalikan',
    ];

    protected $fillable = ['number', 'user_id', 'plan_id', 'service_id', 'coupon_id', 'type', 'addon_ports', 'subtotal', 'discount', 'total', 'status', 'gateway', 'gateway_ref', 'payment_payload', 'due_at', 'paid_at'];

    protected function casts(): array
    {
        return [
            'payment_payload' => 'encrypted:array',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'addon_ports' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function isPayable(): bool
    {
        return $this->status === 'unpaid' && (! $this->due_at || $this->due_at->isFuture());
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function generateNumber(): string
    {
        return 'HYN-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }
}
