<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'type', 'value', 'max_uses', 'used_count', 'min_amount', 'starts_at', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'is_active' => 'boolean'];
    }

    public function isUsableFor(int $amount): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->expires_at || $this->expires_at->isFuture())
            && (! $this->max_uses || $this->used_count < $this->max_uses)
            && $amount >= $this->min_amount;
    }

    public function discountFor(int $amount): int
    {
        $d = $this->type === 'fixed' ? $this->value : intdiv($amount * min(100, $this->value), 100);

        return (int) min($amount, $d);
    }
}
