<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Plan extends Model
{
    private static ?bool $hasTranslationsTableCache = null;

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

        if ($target !== 'id' && ((int) $this->price_usd > 0 || (int) $this->price_idr === 0)) {
            return $this->formattedPriceUsd();
        }

        return $this->formattedPriceIdr();
    }

    public static function resetSchemaCache(): void
    {
        self::$hasTranslationsTableCache = null;
    }

    public static function hasTranslationsTable(): bool
    {
        if (self::$hasTranslationsTableCache === null || app()->runningUnitTests()) {
            try {
                self::$hasTranslationsTableCache = Schema::hasTable('plan_translations');
            } catch (\Throwable) {
                self::$hasTranslationsTableCache = false;
            }
        }

        return self::$hasTranslationsTableCache;
    }

    public static function ensureTranslationsReady(): bool
    {
        if (self::hasTranslationsTable()) {
            return true;
        }

        Guide::ensureBootstrapped();
        self::resetSchemaCache();

        return self::hasTranslationsTable();
    }

    /**
     * Eager-load plan translations only when plan_translations table exists.
     *
     * @return list<string>
     */
    public static function translationRelations(string $prefix = ''): array
    {
        if (! self::ensureTranslationsReady()) {
            return [];
        }

        return [$prefix !== '' ? $prefix.'.translations' : 'translations'];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PlanTranslation::class, 'plan_id');
    }

    public function translation(?string $locale = null): ?PlanTranslation
    {
        $target = $locale ?? current_locale();
        if ($target === 'id' || ! self::hasTranslationsTable()) {
            return null;
        }

        if ($this->relationLoaded('translations')) {
            return $this->translations->firstWhere('locale', $target)
                ?? ($target !== 'en' ? $this->translations->firstWhere('locale', 'en') : null);
        }

        $exact = $this->translations()->where('locale', $target)->first();
        if ($exact !== null || $target === 'en') {
            return $exact;
        }

        return $this->translations()->where('locale', 'en')->first();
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

        return match ($target) {
            'id' => $this->isLifetime() ? 'sekali bayar (Lifetime)' : 'per tahun',
            'ja' => $this->isLifetime() ? '買い切り (Lifetime)' : '年額',
            'ar' => $this->isLifetime() ? 'دفعة واحدة (Lifetime)' : 'سنويا',
            'es' => $this->isLifetime() ? 'pago unico (Lifetime)' : 'por ano',
            'zh' => $this->isLifetime() ? '一次性买断 (Lifetime)' : '每年',
            'de' => $this->isLifetime() ? 'einmalig (Lifetime)' : 'pro Jahr',
            'fr' => $this->isLifetime() ? 'paiement unique (Lifetime)' : 'par an',
            'pt' => $this->isLifetime() ? 'pagamento unico (Lifetime)' : 'por ano',
            'ko' => $this->isLifetime() ? '일회성 결제 (Lifetime)' : '연간',
            'hi' => $this->isLifetime() ? 'एकमुश्त भुगतान (Lifetime)' : 'प्रति वर्ष',
            'ru' => $this->isLifetime() ? 'единоразово (Lifetime)' : 'в год',
            'it' => $this->isLifetime() ? 'pagamento unico (Lifetime)' : 'all\'anno',
            'tr' => $this->isLifetime() ? 'tek seferlik (Lifetime)' : 'yıllık',
            'th' => $this->isLifetime() ? 'จ่ายครั้งเดียว (Lifetime)' : 'ต่อปี',
            default => $this->isLifetime() ? 'one-time (Lifetime)' : 'per year',
        };
    }
}
