<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const TYPES = [
        'vpn_remote' => 'VPN Remote',
        'vpn_speedtest' => 'VPN Speedtest',
        'ip_public' => 'IP Public',
        'genieacs' => 'GenieACS Cloud',
    ];

    protected $fillable = ['slug', 'name', 'type', 'tagline', 'description', 'features', 'icon', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_active' => 'boolean'];
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class)->orderBy('duration_months');
    }

    public function activePlans(): HasMany
    {
        return $this->plans()->where('is_active', true)->where('is_trial', false);
    }

    public function trialPlan(): ?Plan
    {
        return $this->plans()->where('is_active', true)->where('is_trial', true)->first();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function startingPrice(): ?int
    {
        $plans = $this->activePlans;

        return $plans->isEmpty() ? null : (int) $plans->min(fn (Plan $p) => $p->monthlyPrice());
    }
}
