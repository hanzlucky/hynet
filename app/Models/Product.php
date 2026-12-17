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

    protected $fillable = ['slug', 'name', 'type', 'tagline', 'description', 'features', 'icon', 'addon_port_price', 'sort_order', 'is_active'];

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

    /** Highlight singkat untuk kartu paket, per tipe produk (lihat config/hynet.php). */
    public function highlights(): array
    {
        return config('hynet.plan_highlights.'.$this->type, config('hynet.plan_highlights.default', []));
    }

    public function trialUsedBy(?User $user): bool
    {
        return $user !== null && Invoice::where('user_id', $user->id)
            ->whereHas('plan', fn ($q) => $q->where('product_id', $this->id)->where('is_trial', true))
            ->whereIn('status', ['unpaid', 'paid'])->exists();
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

        // Harga "mulai" = paket durasi terpendek (biasanya 1 bulan), bukan setara-bulanan paket 12 bulan,
        // supaya angka yang dilihat pelanggan sama dengan yang dibayar.
        $shortest = $plans->sortBy(fn (Plan $p) => [$p->duration_months, $p->price])->first();

        return $shortest ? $shortest->monthlyPrice() : null;
    }
}
