<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Plan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'price_idr',
        'price_usd',
        'billing_cycle',
        'max_activations',
        'features',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',
            'price_usd' => 'integer',
            'max_activations' => 'integer',
            'features' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<License, $this>
     */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function formattedPriceIdr(): string
    {
        return 'Rp '.number_format((int) $this->price_idr, 0, ',', '.');
    }

    public function formattedPriceUsd(): string
    {
        $dollars = (int) round(((int) $this->price_usd) / 100);

        return '$'.number_format($dollars, 0);
    }

    public function formattedPrice(?string $locale = null): string
    {
        $target = $locale ?? current_locale();

        if ($target === 'en' && (int) $this->price_usd > 0) {
            return $this->formattedPriceUsd();
        }

        return $this->formattedPriceIdr();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PlanTranslation::class, 'plan_id');
    }

    public function translation(?string $locale = null): ?PlanTranslation
    {
        $target = $locale ?? current_locale();
        if ($target === 'id' || ! Schema::hasTable('plan_translations')) {
            return null;
        }

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $target);
        }

        return $this->translations()->where('locale', $target)->first();
    }

    public function localizedName(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->name) !== '')
            ? (string) $trans->name
            : (string) $this->name;
    }

    public function localizedTagline(?string $locale = null): string
    {
        $trans = $this->translation($locale);
        if ($trans && trim((string) ($trans->tagline ?? '')) !== '') {
            return (string) $trans->tagline;
        }

        return (string) ($this->tagline ?? '');
    }

    /**
     * @return list<string>
     */
    public function localizedFeatures(?string $locale = null): array
    {
        $trans = $this->translation($locale);
        if ($trans && is_array($trans->features) && count($trans->features) > 0) {
            return array_values(array_map('strval', $trans->features));
        }

        return is_array($this->features) ? array_values(array_map('strval', $this->features)) : [];
    }

    public function isUnlimited(): bool
    {
        return (int) $this->max_activations === 0;
    }

    public function isLifetime(): bool
    {
        return strtolower((string) $this->billing_cycle) === 'lifetime';
    }

    public function billingLabel(?string $locale = null): string
    {
        $target = $locale ?? current_locale();
        if ($target === 'en') {
            return $this->isLifetime() ? 'one-time (Lifetime)' : 'per year';
        }

        return $this->isLifetime() ? 'sekali bayar (Lifetime)' : 'per tahun';
    }
}
