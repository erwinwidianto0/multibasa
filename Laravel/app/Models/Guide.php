<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\GuideTocBuilder;
use Database\Seeders\GuideSeeder;
use Database\Seeders\MultilingualContentSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Guide extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const SEED_FLAG_KEY = 'guides_seeded_v1';
    public const SEED_EN_FLAG_KEY = 'multilingual_en_seeded_v1';

    private static ?bool $hasTranslationsTableCache = null;

    private static bool $migrateAttemptedInProcess = false;

    private static bool $bootstrapVerifiedInProcess = false;

    /**
     * Per-instance cache of processed TOC HTML & extracted headings keyed by locale.
     *
     * @var array<string, array{html: string, items: array<int, array{id: string, text: string, level: int, depth: int}>}>
     */
    private array $renderedTocCache = [];

    /**
     * Trusted first-party SVG guide illustrations available in public/images/guides/.
     *
     * @var array<string, string>
     */
    public const PRESET_IMAGES = [
        'images/guides/guide-quickstart.svg' => 'Setup Wizard & Quickstart',
        'images/guides/guide-byok-ai.svg' => 'Konfigurasi BYOK AI',
        'images/guides/guide-seo-hreflang.svg' => 'SEO Internasional & Hreflang',
        'images/guides/guide-woocommerce-hpos.svg' => 'WooCommerce HPOS',
        'images/guides/guide-elementor-atomic.svg' => 'Elementor v3 & v4 Atomic',
        'images/guides/guide-gettext-theme.svg' => 'Gettext PO/MO/L10n',
        'images/guides/guide-performance-cache.svg' => 'Performa & Token Shielding',
    ];

    /**
     * Trusted first-party author avatars available in public/images/avatars/.
     *
     * @var array<string, string>
     */
    public const PRESET_AVATARS = [
        'images/avatars/avatar-1.svg' => 'Avatar 1 (Lead Core)',
        'images/avatars/avatar-2.svg' => 'Avatar 2 (AI Architect)',
        'images/avatars/avatar-3.svg' => 'Avatar 3 (Technical SEO)',
        'images/avatars/avatar-4.svg' => 'Avatar 4 (Frontend Design)',
    ];

    protected $fillable = [
        'guide_category_id',
        'user_id',
        'title',
        'slug',
        'excerpt',
        'content_html',
        'author_name',
        'author_role',
        'author_avatar',
        'image_path',
        'image_alt',
        'read_time',
        'status',
        'is_featured',
        'meta_title',
        'meta_description',
        'focus_keywords',
        'seo_robots',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image',
        'schema_type',
        'seo_score',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'read_time' => 'integer',
            'seo_score' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Up to 5 comma-separated focus keywords (Rank Math PRO style).
     *
     * @return list<string>
     */
    public function focusKeywordsList(): array
    {
        $raw = (string) ($this->focus_keywords ?? '');
        if (trim($raw) === '') {
            return [];
        }

        $items = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $raw)),
            static fn (string $k): bool => $k !== ''
        )));

        return array_slice($items, 0, 5);
    }

    public function primaryFocusKeyword(): string
    {
        $list = $this->focusKeywordsList();

        return $list[0] ?? '';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GuideCategory::class, 'guide_category_id');
    }

    public function authorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(GuideTranslation::class, 'guide_id');
    }

    public function translation(?string $locale = null): ?GuideTranslation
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

    public function hasCompleteTranslation(string $locale = 'en'): bool
    {
        if ($locale === 'id') {
            return trim((string) $this->title) !== ''
                && trim((string) $this->slug) !== ''
                && trim(strip_tags((string) $this->content_html)) !== '';
        }

        if (! self::hasTranslationsTable()) {
            return false;
        }

        $trans = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();
        if (! $trans) {
            return false;
        }

        return trim((string) $trans->title) !== ''
            && trim((string) $trans->slug) !== ''
            && trim(strip_tags((string) $trans->content_html)) !== '';
    }

    public function isPublishedAndVisible(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && ! $this->trashed();
    }

    public function localizedTitle(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->title) !== '')
            ? (string) $trans->title
            : (string) $this->title;
    }

    public function localizedSlug(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->slug) !== '')
            ? (string) $trans->slug
            : (string) $this->slug;
    }

    public function localizedExcerpt(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->excerpt) !== '')
            ? (string) $trans->excerpt
            : (string) $this->excerpt;
    }

    public function localizedContentHtml(?string $locale = null): string
    {
        $trans = $this->translation($locale);

        return ($trans && trim((string) $trans->content_html) !== '')
            ? (string) $trans->content_html
            : (string) $this->content_html;
    }

    public function localizedAuthorName(?string $locale = null): string
    {
        $target = $locale ?? current_locale();
        $name = trim((string) ($this->author_name ?? ''));

        if ($name === '' || strcasecmp($name, 'Tim MultiBasa') === 0 || strcasecmp($name, 'MultiBasa Team') === 0) {
            return $target !== 'id' ? 'MultiBasa Team' : 'Tim MultiBasa';
        }

        return $name;
    }

    public function localizedAuthorRole(?string $locale = null): string
    {
        $target = $locale ?? current_locale();
        $trans = $this->translation($target);
        if ($trans && trim((string) ($trans->author_role ?? '')) !== '') {
            return (string) $trans->author_role;
        }

        $role = trim((string) ($this->author_role ?? ''));
        if ($role !== '') {
            if ($target !== 'id' && $role === 'Tim Teknis MultiBasa') {
                return 'MultiBasa Engineering Team';
            }

            return $role;
        }

        return $target !== 'id' ? 'MultiBasa Engineering Team' : 'Tim Teknis MultiBasa';
    }

    public function localizedImageAlt(?string $locale = null): string
    {
        $trans = $this->translation($locale);
        if ($trans && trim((string) ($trans->image_alt ?? '')) !== '') {
            return (string) $trans->image_alt;
        }

        return trim((string) ($this->image_alt ?? '')) !== ''
            ? (string) $this->image_alt
            : $this->localizedTitle($locale);
    }

    public function localizedSeo(string $field, ?string $locale = null): ?string
    {
        $target = $locale ?? current_locale();
        $trans = $this->translation($target);

        if ($trans) {
            $value = trim((string) ($trans->{$field} ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        if ($target !== 'id') {
            return match ($field) {
                'meta_title', 'og_title' => $this->localizedTitle($target),
                'meta_description', 'og_description' => $this->localizedExcerpt($target),
                default => null,
            };
        }

        $raw = trim((string) ($this->{$field} ?? ''));

        return $raw !== '' ? $raw : null;
    }

    public static function findByAnySlug(string $slug): ?self
    {
        $clean = trim(rawurldecode($slug));
        if ($clean === '') {
            return null;
        }

        $guide = static::published()
            ->with(self::translationRelations())
            ->where('slug', $clean)
            ->first();

        if ($guide) {
            return $guide;
        }

        if (self::hasTranslationsTable()) {
            $guideId = GuideTranslation::query()
                ->where('slug', $clean)
                ->whereHas('guide', static fn ($q) => $q->where('status', self::STATUS_PUBLISHED)->whereNull('deleted_at'))
                ->value('guide_id');

            if ($guideId) {
                return static::published()
                    ->with(self::translationRelations())
                    ->where('id', (int) $guideId)
                    ->first();
            }
        }

        return null;
    }

    public static function sanitizeUnicodeSlug(string $raw, int $maxChars = 120): string
    {
        $clean = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($clean === '') {
            return '';
        }

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($clean, \Normalizer::FORM_C);
            if (is_string($normalized) && $normalized !== '') {
                $clean = $normalized;
            }
        }

        $clean = mb_strtolower($clean, 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}\p{M}-]+/u', '-', $clean) ?? '';
        $clean = preg_replace('/-+/u', '-', $clean) ?? '';
        $clean = trim($clean, '-');

        if ($clean === '') {
            return '';
        }

        if ($maxChars > 0 && mb_strlen($clean, 'UTF-8') > $maxChars) {
            $clean = trim(mb_substr($clean, 0, $maxChars, 'UTF-8'), '-');
        }

        return $clean;
    }

    public static function sanitizeLocalizedSlug(string $raw, string $locale = 'en', int $maxChars = 120): string
    {
        $latinLocales = ['id', 'en', 'es', 'de', 'fr', 'pt', 'it', 'tr'];
        if (in_array($locale, $latinLocales, true)) {
            $ascii = Str::slug($raw);
            if ($ascii !== '') {
                return $maxChars > 0 ? trim(substr($ascii, 0, $maxChars), '-') : $ascii;
            }
        }

        return self::sanitizeUnicodeSlug($raw, $maxChars);
    }

    public static function needsSlugTranslation(self $guide, string $locale): bool
    {
        if ($locale === 'id' || ! self::hasTranslationsTable()) {
            return false;
        }

        $trans = $guide->relationLoaded('translations')
            ? $guide->translations->firstWhere('locale', $locale)
            : $guide->translations()->where('locale', $locale)->first();

        if (! $trans) {
            return false;
        }

        $locSlug = mb_strtolower(trim((string) ($trans->slug ?? '')), 'UTF-8');
        if ($locSlug === '') {
            return true;
        }

        $srcSlug = mb_strtolower(trim((string) $guide->slug), 'UTF-8');
        if ($srcSlug !== '' && $locSlug === $srcSlug) {
            return true;
        }

        if ($locale !== 'en') {
            $enTrans = $guide->relationLoaded('translations')
                ? $guide->translations->firstWhere('locale', 'en')
                : $guide->translations()->where('locale', 'en')->first();
            $enSlug = mb_strtolower(trim((string) ($enTrans?->slug ?? '')), 'UTF-8');
            if ($enSlug !== '' && $locSlug === $enSlug) {
                return true;
            }
        }

        return false;
    }

    public static function generateUniqueTranslationSlug(string $title, string $locale = 'en', ?int $ignoreGuideId = null): string
    {
        $base = self::sanitizeLocalizedSlug($title, $locale, 120);
        if ($base === '') {
            $base = 'guide';
        }

        if (! self::hasTranslationsTable()) {
            return $base;
        }

        $slug = $base;
        $counter = 2;

        while (GuideTranslation::query()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->when($ignoreGuideId !== null, fn (Builder $q) => $q->where('guide_id', '!=', $ignoreGuideId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public static function resetSchemaCache(): void
    {
        self::$hasTranslationsTableCache = null;
        self::$migrateAttemptedInProcess = false;
        self::$bootstrapVerifiedInProcess = false;
    }

    public static function hasTranslationsTable(): bool
    {
        if (self::$hasTranslationsTableCache === null || app()->runningUnitTests()) {
            try {
                self::$hasTranslationsTableCache = Schema::hasTable('guide_translations');
            } catch (\Throwable) {
                self::$hasTranslationsTableCache = false;
            }
        }

        return self::$hasTranslationsTableCache;
    }

    /**
     * Safely eager-load guide (and optional category) translations only when tables exist.
     *
     * @return list<string>
     */
    public static function translationRelations(bool $withCategory = true): array
    {
        $relations = [];
        if ($withCategory) {
            $relations[] = GuideCategory::hasTranslationsTable() ? 'category.translations' : 'category';
        }
        if (self::hasTranslationsTable()) {
            $relations[] = 'translations';
        }

        return $relations;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public static function estimateReadTime(?string $html): int
    {
        $plain = trim(strip_tags((string) ($html ?? '')));
        if ($plain === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($count / 200));
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'panduan';
        }

        $slug = $base;
        $counter = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    public function resolveImageUrl(): string
    {
        $path = trim((string) ($this->image_path ?? ''));

        if ($path === '') {
            return asset('images/guides/guide-quickstart.svg');
        }

        if (str_starts_with($path, 'guide_media:')) {
            $filename = substr($path, strlen('guide_media:'));
            if (
                $filename !== ''
                && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1
                && Storage::disk('guide_media')->exists($filename)
            ) {
                return route('media.guides', ['filename' => $filename]);
            }

            return asset('images/guides/guide-quickstart.svg');
        }

        if (str_starts_with(ltrim($path, '/'), 'media/guides/')) {
            $filename = basename(ltrim($path, '/'));
            if (
                $filename !== ''
                && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1
                && Storage::disk('guide_media')->exists($filename)
            ) {
                return route('media.guides', ['filename' => $filename]);
            }

            return asset('images/guides/guide-quickstart.svg');
        }

        if (array_key_exists($path, self::PRESET_IMAGES)) {
            return asset($path);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $relative = ltrim($path, '/');
        if ($relative !== '' && is_file(public_path($relative))) {
            return asset($relative);
        }

        return asset('images/guides/guide-quickstart.svg');
    }

    public function resolveAvatarUrl(): string
    {
        $avatar = trim((string) ($this->author_avatar ?? ''));

        if ($avatar !== '' && array_key_exists($avatar, self::PRESET_AVATARS)) {
            return asset($avatar);
        }

        return asset('images/avatars/avatar-1.svg');
    }

    public function formattedDate(?string $locale = null): string
    {
        $date = $this->published_at ?? $this->created_at ?? now();

        return ($locale ?? current_locale()) !== 'id'
            ? self::formatEnglishDate($date)
            : self::formatIndonesianDate($date);
    }

    public function formattedUpdatedDate(?string $locale = null): ?string
    {
        $published = $this->published_at ?? $this->created_at;
        if ($this->updated_at === null || $published === null) {
            return null;
        }

        if ($this->updated_at->lte($published->copy()->addDay())) {
            return null;
        }

        return ($locale ?? current_locale()) !== 'id'
            ? self::formatEnglishDate($this->updated_at)
            : self::formatIndonesianDate($this->updated_at);
    }

    private static function formatEnglishDate(\DateTimeInterface $date): string
    {
        return $date->format('M j, Y');
    }

    private static function formatIndonesianDate(\DateTimeInterface $date): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $m = $months[(int) $date->format('n')] ?? $date->format('M');

        return $date->format('j') . ' ' . $m . ' ' . $date->format('Y');
    }

    /**
     * Extract TOC items and inject deterministic anchor IDs into content_html.
     *
     * @return array{html: string, items: array<int, array{id: string, text: string, level: int, depth: int}>}
     */
    public function renderWithToc(?string $locale = null): array
    {
        $target = $locale ?? current_locale();
        if (! isset($this->renderedTocCache[$target])) {
            $this->renderedTocCache[$target] = GuideTocBuilder::process($this->localizedContentHtml($target));
        }

        return $this->renderedTocCache[$target];
    }

    /**
     * Format this guide into the exact payload consumed by @uiarc/blog-grid.
     *
     * @return array<string, mixed>
     */
    public function toBlogGridPayload(?string $locale = null): array
    {
        $target = $locale ?? current_locale();
        $date = $this->published_at ?? $this->created_at ?? now();
        $rendered = $this->renderWithToc($target);
        $tocItems = count($rendered['items']) >= 2 ? $rendered['items'] : [];
        $contentHtml = $rendered['html'];
        $title = $this->localizedTitle($target);
        $slug = $this->localizedSlug($target);

        try {
            $contentHtml = app(\App\Services\Seo\ContentSeoTransformer::class)->transformHtml($contentHtml, $title);
        } catch (\Throwable) {
            // Fall back safely if site_settings is unavailable.
        }

        $localeMgr = locale_manager();
        $req = request();
        $sourceLocale = $localeMgr->contentSourceLocale();
        $hasEn = $this->hasCompleteTranslation('en');
        $seoBase = $localeMgr->resolveCanonicalBase();
        $idPath = $localeMgr->route('docs.show', ['slug' => $this->slug], $sourceLocale, false);

        $alternateUrls = [];
        $switchUrls = [];

        $targetPath = $idPath;
        $targetHasDoc = $target === $sourceLocale;

        foreach ($localeMgr->supportedLocales() as $code) {
            $isSource = $code === $sourceLocale;
            $hasNativeCode = $isSource || $this->hasCompleteTranslation($code);
            $hasCodeDoc = $isSource
                ? true
                : ($code === 'en' ? $hasEn : ($hasNativeCode || $hasEn));
            $codeSlug = $isSource ? (string) $this->slug : $this->localizedSlug($code);
            $codeDocPath = $hasCodeDoc
                ? $localeMgr->route('docs.show', ['slug' => $codeSlug], $code, false)
                : null;
            $codeSwitchPath = $codeDocPath ?? $localeMgr->route('docs', [], $code, false);

            $switchUrls[$code] = $localeMgr->switchUrlForRelativePath($req, $code, $codeSwitchPath);
            if ($hasNativeCode && $codeDocPath !== null) {
                $hreflang = (string) ($localeMgr->meta($code)['hreflang'] ?? $code);
                $alternateUrls[$hreflang] = $seoBase . $codeDocPath;
            }
            if ($code === $target && $codeDocPath !== null) {
                $targetPath = $codeDocPath;
                $targetHasDoc = true;
            }
        }

        $defaultHreflang = (string) ($localeMgr->meta($localeMgr->defaultLocale())['hreflang'] ?? $localeMgr->defaultLocale());
        $sourceHreflang = (string) ($localeMgr->meta($sourceLocale)['hreflang'] ?? $sourceLocale);
        $alternateUrls['x-default'] = $alternateUrls[$defaultHreflang] ?? $alternateUrls[$sourceHreflang] ?? ($seoBase . $idPath);

        $canonicalUrl = trim((string) ($this->canonical_url ?? ''));
        if ($canonicalUrl === '') {
            $targetHreflang = (string) ($localeMgr->meta($target)['hreflang'] ?? $target);
            if (isset($alternateUrls[$targetHreflang])) {
                $canonicalUrl = $alternateUrls[$targetHreflang];
            } elseif ($target !== $sourceLocale && isset($alternateUrls['en'])) {
                $canonicalUrl = $alternateUrls['en'];
            } else {
                $canonicalUrl = $seoBase . $targetPath;
            }
        }

        $url = $targetHasDoc
            ? lroute('docs.show', ['slug' => $slug], $target)
            : lroute('docs.show', ['slug' => $this->slug], $sourceLocale);
        $path = $targetPath;

        return [
            'id' => $slug,
            'slug' => $slug,
            'path' => $path,
            'url' => $url,
            'canonicalUrl' => $canonicalUrl,
            'alternateUrls' => $alternateUrls,
            'switchUrls' => $switchUrls,
            'title' => $title,
            'excerpt' => $this->localizedExcerpt($target),
            'category' => $this->category?->localizedName($target) ?? __('js.default_cat_general'),
            'categoryColor' => $this->category?->color ?? 'teal',
            'date' => $date->format('Y-m-d'),
            'formattedDate' => $this->formattedDate($target),
            'updatedDate' => $this->updated_at?->format('Y-m-d'),
            'formattedUpdatedDate' => $this->formattedUpdatedDate($target),
            'readTime' => max(1, (int) $this->read_time),
            'author' => [
                'name' => $this->localizedAuthorName($target),
                'role' => $this->localizedAuthorRole($target),
                'avatar' => $this->resolveAvatarUrl(),
            ],
            'image' => [
                'src' => $this->resolveImageUrl(),
                'alt' => $this->localizedImageAlt($target),
            ],
            'featured' => (bool) $this->is_featured,
            'contentHtml' => $contentHtml,
            'toc' => $tocItems,
        ];
    }

    /**
     * Auto-migrate tables if missing and seed initial 7 guides once on first boot.
     * Never resurrects guides if Admin intentionally deleted them later.
     *
     * Performance (Website Audit 2026-12): the full check issues ~15 information_schema queries,
     * which previously ran on EVERY public request and amplified load on shared hosting. Once the
     * schema + seed flags are confirmed, the result is memoized per process and cached for 10 minutes,
     * keyed by the migration-file count so a deploy that adds migrations re-checks immediately.
     */
    public static function ensureBootstrapped(): void
    {
        $testing = app()->runningUnitTests();
        $cacheKey = null;

        if (! $testing) {
            if (self::$bootstrapVerifiedInProcess) {
                return;
            }
            $cacheKey = 'mlbs_guides_bootstrap_ok:' . count(glob(database_path('migrations/*.php')) ?: []);
            try {
                if (Cache::get($cacheKey) === true) {
                    self::$bootstrapVerifiedInProcess = true;

                    return;
                }
            } catch (\Throwable) {
                // Cache store unavailable: fall through to the full check.
            }
        }

        if (self::runBootstrapChecks() && $cacheKey !== null) {
            self::$bootstrapVerifiedInProcess = true;
            try {
                Cache::put($cacheKey, true, now()->addMinutes(10));
            } catch (\Throwable) {
                // Non-fatal.
            }
        }
    }

    /**
     * @return bool True when schema exists and both seed flags are confirmed (safe to cache).
     */
    private static function runBootstrapChecks(): bool
    {
        try {
            $missingSchema = ! Schema::hasTable('guide_categories')
                || ! Schema::hasTable('guides')
                || ! Schema::hasTable('guide_category_translations')
                || ! Schema::hasTable('guide_translations')
                || ! Schema::hasTable('plan_translations')
                || ! Schema::hasTable('contact_messages')
                || ! Schema::hasTable('seo_redirects')
                || ! Schema::hasTable('free_installations')
                || (Schema::hasTable('guides') && ! Schema::hasColumn('guides', 'seo_robots'));

            if ($missingSchema && (! self::$migrateAttemptedInProcess || app()->runningUnitTests())) {
                self::$migrateAttemptedInProcess = true;
                Artisan::call('migrate', ['--force' => true]);
                self::$hasTranslationsTableCache = null;
                GuideCategory::resetSchemaCache();
                Plan::resetSchemaCache();
            }

            if (! Schema::hasTable('guides') || ! Schema::hasTable('guide_categories')) {
                return false;
            }

            if (SiteSetting::get(self::SEED_FLAG_KEY) !== '1') {
                if (static::withTrashed()->exists()) {
                    SiteSetting::set(self::SEED_FLAG_KEY, '1');
                } else {
                    (new GuideSeeder())->run();
                }
            }

            if (
                Schema::hasTable('guide_translations')
                && Schema::hasTable('guide_category_translations')
                && Schema::hasTable('plan_translations')
                && (
                    SiteSetting::get(self::SEED_EN_FLAG_KEY) !== '1'
                    || (Plan::query()->exists() && ! PlanTranslation::query()->where('locale', 'en')->exists())
                )
                && static::query()->exists()
            ) {
                (new MultilingualContentSeeder())->run();
                if (GuideTranslation::query()->where('locale', 'en')->exists()) {
                    SiteSetting::set(self::SEED_EN_FLAG_KEY, '1');
                }
            }

            return SiteSetting::get(self::SEED_FLAG_KEY) === '1'
                && SiteSetting::get(self::SEED_EN_FLAG_KEY) === '1';
        } catch (\Throwable) {
            // Fail-safe: avoid crashing storefront if DB is unavailable or lacks DDL privileges.
            return false;
        }
    }
}
