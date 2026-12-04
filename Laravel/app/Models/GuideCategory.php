<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GuideCategory extends Model
{
    private static ?bool $hasTranslationsTableCache = null;

    public static function resetSchemaCache(): void
    {
        self::$hasTranslationsTableCache = null;
    }

    public static function hasTranslationsTable(): bool
    {
        if (self::$hasTranslationsTableCache === null || app()->runningUnitTests()) {
            try {
                self::$hasTranslationsTableCache = Schema::hasTable('guide_category_translations');
            } catch (\Throwable) {
                self::$hasTranslationsTableCache = false;
            }
        }

        return self::$hasTranslationsTableCache;
    }

    /**
     * @return list<string>
     */
    public static function translationRelations(): array
    {
        if (! self::hasTranslationsTable()) {
            Guide::ensureBootstrapped();
            self::resetSchemaCache();
        }

        return self::hasTranslationsTable() ? ['translations'] : [];
    }

    /**
     * Arc UI categorical badge colors (strictly separate from status tones).
     *
     * @var array<string, string>
     */
    public const COLORS = [
        'teal' => 'Teal',
        'sky' => 'Biru langit',
        'violet' => 'Ungu lembut',
        'amber' => 'Kuning hangat',
        'rose' => 'Mawar',
    ];

    /**
     * Localized label map for Guide Category colors (preserves COLORS keys for validation).
     *
     * @return array<string, string>
     */
    public static function localizedColors(): array
    {
        return [
            'teal' => __('admin_guides.color_teal'),
            'sky' => __('admin_guides.color_sky'),
            'violet' => __('admin_guides.color_violet'),
            'amber' => __('admin_guides.color_amber'),
            'rose' => __('admin_guides.color_rose'),
        ];
    }

    protected $fillable = [
        'name',
        'slug',
        'color',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function guides(): HasMany
    {
        return $this->hasMany(Guide::class, 'guide_category_id');
    }

    public function publishedGuides(): HasMany
    {
        return $this->hasMany(Guide::class, 'guide_category_id')
            ->where('status', Guide::STATUS_PUBLISHED);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(GuideCategoryTranslation::class, 'guide_category_id');
    }

    public function translation(?string $locale = null): ?GuideCategoryTranslation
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

    public function localizedSlug(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->slug) !== '')
            ? (string) $trans->slug
            : (string) $this->slug;
    }

    public function localizedDescription(?string $locale = null): ?string
    {
        $trans = $this->translation($locale);
        if ($trans && trim((string) ($trans->description ?? '')) !== '') {
            return (string) $trans->description;
        }

        return $this->description;
    }

    public static function generateUniqueTranslationSlug(string $name, string $locale = 'en', ?int $ignoreCategoryId = null): string
    {
        $base = Guide::sanitizeLocalizedSlug($name, $locale, 100);
        if ($base === '') {
            $base = 'category';
        }

        if (! self::hasTranslationsTable()) {
            return $base;
        }

        $slug = $base;
        $counter = 2;

        while (GuideCategoryTranslation::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($ignoreCategoryId !== null, fn (Builder $q) => $q->where('guide_category_id', '!=', $ignoreCategoryId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
