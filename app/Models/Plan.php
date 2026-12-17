<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Plan extends Model
{
    public const DURATIONS = [1 => '1 Bulan', 3 => '3 Bulan', 6 => '6 Bulan', 12 => '12 Bulan'];

    protected $fillable = ['product_id', 'name', 'duration_months', 'duration_days', 'is_trial', 'badge', 'price', 'original_price', 'specs', 'lynk_url', 'is_active'];

    protected function casts(): array
    {
        return ['specs' => 'array', 'is_active' => 'boolean', 'is_trial' => 'boolean', 'price' => 'integer', 'original_price' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function extend(Carbon $from): Carbon
    {
        $to = $from->copy();
        if ($this->duration_months) {
            $to = $to->addMonthsNoOverflow($this->duration_months);
        }
        if ($this->duration_days) {
            $to = $to->addDays($this->duration_days);
        }

        return $to;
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
        if (! $this->duration_months && $this->duration_days) {
            return ($this->is_trial ? 'Trial ' : '').$this->duration_days.' Hari';
        }

        return self::DURATIONS[$this->duration_months] ?? $this->duration_months.' Bulan';
    }
}
