<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\GuideTocBuilder;
use Database\Seeders\GuideSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Guide extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const SEED_FLAG_KEY = 'guides_seeded_v1';

    /**
     * Per-instance cache of processed TOC HTML & extracted headings.
     *
     * @var array{html: string, items: array<int, array{id: string, text: string, level: int, depth: int}>}|null
     */
    private ?array $renderedTocCache = null;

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
            if ($filename !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1) {
                return route('media.guides', ['filename' => $filename]);
            }
        }

        if (array_key_exists($path, self::PRESET_IMAGES)) {
            return asset($path);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public function resolveAvatarUrl(): string
    {
        $avatar = trim((string) ($this->author_avatar ?? ''));

        if ($avatar !== '' && array_key_exists($avatar, self::PRESET_AVATARS)) {
            return asset($avatar);
        }

        return asset('images/avatars/avatar-1.svg');
    }

    public function formattedDate(): string
    {
        $date = $this->published_at ?? $this->created_at ?? now();

        return self::formatIndonesianDate($date);
    }

    public function formattedUpdatedDate(): ?string
    {
        $published = $this->published_at ?? $this->created_at;
        if ($this->updated_at === null || $published === null) {
            return null;
        }

        if ($this->updated_at->lte($published->copy()->addDay())) {
            return null;
        }

        return self::formatIndonesianDate($this->updated_at);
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
    public function renderWithToc(): array
    {
        if ($this->renderedTocCache === null) {
            $this->renderedTocCache = GuideTocBuilder::process($this->content_html);
        }

        return $this->renderedTocCache;
    }

    /**
     * Format this guide into the exact payload consumed by @uiarc/blog-grid.
     *
     * @return array<string, mixed>
     */
    public function toBlogGridPayload(): array
    {
        $date = $this->published_at ?? $this->created_at ?? now();
        $rendered = $this->renderWithToc();
        $tocItems = count($rendered['items']) >= 2 ? $rendered['items'] : [];
        $contentHtml = $rendered['html'];
        try {
            $contentHtml = app(\App\Services\Seo\ContentSeoTransformer::class)->transformHtml($contentHtml, (string) $this->title);
        } catch (\Throwable) {
            // Fall back safely if site_settings is unavailable.
        }

        return [
            'id' => $this->slug,
            'slug' => $this->slug,
            'url' => route('docs.show', ['slug' => $this->slug]),
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'category' => $this->category?->name ?? 'Umum',
            'categoryColor' => $this->category?->color ?? 'teal',
            'date' => $date->format('Y-m-d'),
            'formattedDate' => $this->formattedDate(),
            'updatedDate' => $this->updated_at?->format('Y-m-d'),
            'formattedUpdatedDate' => $this->formattedUpdatedDate(),
            'readTime' => max(1, (int) $this->read_time),
            'author' => [
                'name' => $this->author_name !== '' ? $this->author_name : 'Tim MultiBasa',
                'role' => $this->author_role !== null && $this->author_role !== '' ? $this->author_role : 'Tim Teknis MultiBasa',
                'avatar' => $this->resolveAvatarUrl(),
            ],
            'image' => [
                'src' => $this->resolveImageUrl(),
                'alt' => $this->image_alt !== null && $this->image_alt !== '' ? $this->image_alt : $this->title,
            ],
            'featured' => (bool) $this->is_featured,
            'contentHtml' => $contentHtml,
            'toc' => $tocItems,
        ];
    }

    /**
     * Auto-migrate tables if missing and seed initial 7 guides once on first boot.
     * Never resurrects guides if Admin intentionally deleted them later.
     */
    public static function ensureBootstrapped(): void
    {
        try {
            if (!Schema::hasTable('guide_categories') || !Schema::hasTable('guides')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (!Schema::hasTable('guides') || !Schema::hasTable('guide_categories')) {
                return;
            }

            if (SiteSetting::get(self::SEED_FLAG_KEY) === '1') {
                return;
            }

            if (static::withTrashed()->exists()) {
                SiteSetting::set(self::SEED_FLAG_KEY, '1');
                return;
            }

            (new GuideSeeder())->run();
        } catch (\Throwable) {
            // Fail-safe: avoid crashing storefront if DB is unavailable.
        }
    }
}
