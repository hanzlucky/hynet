<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plan extends Model
{
    public const DURATIONS = [1 => '1 Bulan', 3 => '3 Bulan', 6 => '6 Bulan', 12 => '12 Bulan'];

    protected $fillable = ['product_id', 'name', 'duration_months', 'price', 'original_price', 'specs', 'lynk_url', 'is_active'];

    protected function casts(): array
    {
        return ['specs' => 'array', 'is_active' => 'boolean', 'price' => 'integer', 'original_price' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function monthlyPrice(): int
    {
        return (int) round($this->price / max(1, $this->duration_months));
    }

    public function savingPercent(): ?int
    {
        if (! $this->original_price || $this->original_price <= $this->price) {
            return null;
        }

        return (int) round((1 - $this->price / $this->original_price) * 100);
    }

    public function durationLabel(): string
    {
        return self::DURATIONS[$this->duration_months] ?? $this->duration_months.' Bulan';
    }
}
