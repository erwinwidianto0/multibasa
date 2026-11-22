<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function isUnlimited(): bool
    {
        return (int) $this->max_activations === 0;
    }

    public function isLifetime(): bool
    {
        return strtolower((string) $this->billing_cycle) === 'lifetime';
    }

    public function billingLabel(): string
    {
        return $this->isLifetime() ? 'sekali bayar (Lifetime)' : 'per tahun';
    }
}
