<?php

declare(strict_types=1);

namespace App\Services\Guides;

use App\Jobs\TranslateMissingGuideLocalesJob;
use App\Models\Guide;
use App\Models\GuideTranslation;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Services\Ai\AiTranslatorService;
use App\Services\GuideHtmlSanitizer;
use App\Services\Seo\GuideSeoScorer;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared editorial persistence pipeline for both Admin CMS and MCP AI Agent tools.
 *
 * Centralizes HTML XSS sanitization, unique slug generation, SEO scoring,
 * 301 auto-redirect creation, 10-language translation syncing, and IndexNow pinging.
 */
class GuideEditorialService
{
    public function __construct(
        private readonly GuideHtmlSanitizer $sanitizer,
        private readonly GuideSeoScorer $scorer,
        private readonly SeoSettingsService $seo,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGuide(
        array $data,
        ?string $imagePath,
        string $status,
        ?Carbon $publishedAt,
        ?int $userId,
        string $fallbackAuthorName,
        bool $triggerBackgroundAi = true,
    ): Guide {
        Guide::ensureBootstrapped();

        $sanitizedHtml = $this->sanitizer->sanitize((string) ($data['content_html'] ?? ''));
        $slugSource = trim((string) ($data['slug'] ?? '')) !== ''
            ? (string) $data['slug']
            : (string) $data['title'];
        $slug = Guide::generateUniqueSlug($slugSource);

        $readTime = isset($data['read_time']) && (int) $data['read_time'] > 0
            ? (int) $data['read_time']
            : Guide::estimateReadTime($sanitizedHtml);

        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        if ($excerpt === '') {
            $excerpt = Str::limit(trim(strip_tags($sanitizedHtml)), 240);
        }

        $guide = Guide::query()->create([
            'guide_category_id' => ! empty($data['guide_category_id']) ? (int) $data['guide_category_id'] : null,
            'user_id' => ! empty($data['user_id']) ? (int) $data['user_id'] : $userId,
            'title' => trim((string) $data['title']),
            'slug' => $slug,
            'excerpt' => $excerpt,
            'content_html' => $sanitizedHtml,
            'author_name' => trim((string) ($data['author_name'] ?? '')) !== '' ? trim((string) $data['author_name']) : $fallbackAuthorName,
            'author_role' => trim((string) ($data['author_role'] ?? '')) !== '' ? trim((string) $data['author_role']) : null,
            'author_avatar' => $this->resolveAvatar(isset($data['author_avatar']) ? (string) $data['author_avatar'] : null),
            'image_path' => $imagePath,
            'image_alt' => trim((string) ($data['image_alt'] ?? '')) !== '' ? trim((string) $data['image_alt']) : trim((string) $data['title']),
            'read_time' => $readTime,
            'status' => $status,
            'is_featured' => ! empty($data['is_featured']),
            'meta_title' => $this->nullableTrim($data['meta_title'] ?? null),
            'meta_description' => $this->nullableTrim($data['meta_description'] ?? null),
            'focus_keywords' => $this->nullableTrim($data['focus_keywords'] ?? null),
            'seo_robots' => $this->nullableTrim($data['seo_robots'] ?? null),
            'canonical_url' => $this->nullableTrim($data['canonical_url'] ?? null),
            'og_title' => $this->nullableTrim($data['og_title'] ?? null),
            'og_description' => $this->nullableTrim($data['og_description'] ?? null),
            'og_image' => $this->nullableTrim($data['og_image'] ?? null),
            'schema_type' => $this->nullableTrim($data['schema_type'] ?? null) ?? 'TechArticle',
            'published_at' => $publishedAt,
        ]);

        $scoreResult = $this->scorer->score($guide);
        $guide->update(['seo_score' => $scoreResult['score']]);

        $submittedTranslations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $this->syncAllTranslations($guide, $submittedTranslations, $data, $status, false);

        if (Guide::hasTranslationsTable()) {
            $guide->load('translations');
        }

        SiteSetting::set(Guide::SEED_FLAG_KEY, '1');

        if ($status === Guide::STATUS_PUBLISHED) {
            if ($triggerBackgroundAi) {
                $this->dispatchMissingTranslationsIfEnabled($guide);
            }
            $this->safeAutoPing($guide);
        }

        return $guide->fresh(['category', 'translations']) ?? $guide;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateGuide(
        Guide $guide,
        array $data,
        ?string $imagePath,
        string $status,
        ?Carbon $publishedAt,
        bool $triggerBackgroundAi = true,
    ): Guide {
        $sanitizedHtml = $this->sanitizer->sanitize((string) ($data['content_html'] ?? $guide->content_html));
        $oldSlug = (string) $guide->slug;
        $wasPublished = $guide->status === Guide::STATUS_PUBLISHED;

        $slugSource = trim((string) ($data['slug'] ?? '')) !== ''
            ? (string) $data['slug']
            : (string) ($data['title'] ?? $guide->title);
        $slug = Guide::generateUniqueSlug($slugSource, $guide->id);

        $readTime = isset($data['read_time']) && (int) $data['read_time'] > 0
            ? (int) $data['read_time']
            : Guide::estimateReadTime($sanitizedHtml);

        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        if ($excerpt === '') {
            $excerpt = Str::limit(trim(strip_tags($sanitizedHtml)), 240);
        }

        $guide->update([
            'guide_category_id' => array_key_exists('guide_category_id', $data)
                ? (! empty($data['guide_category_id']) ? (int) $data['guide_category_id'] : null)
                : $guide->guide_category_id,
            'user_id' => ! empty($data['user_id']) ? (int) $data['user_id'] : $guide->user_id,
            'title' => trim((string) ($data['title'] ?? $guide->title)),
            'slug' => $slug,
            'excerpt' => $excerpt,
            'content_html' => $sanitizedHtml,
            'author_name' => trim((string) ($data['author_name'] ?? '')) !== '' ? trim((string) $data['author_name']) : $guide->author_name,
            'author_role' => array_key_exists('author_role', $data)
                ? $this->nullableTrim($data['author_role'])
                : $guide->author_role,
            'author_avatar' => $this->resolveAvatar((string) ($data['author_avatar'] ?? $guide->author_avatar)),
            'image_path' => $imagePath,
            'image_alt' => trim((string) ($data['image_alt'] ?? '')) !== '' ? trim((string) $data['image_alt']) : trim((string) ($data['title'] ?? $guide->title)),
            'read_time' => $readTime,
            'status' => $status,
            'is_featured' => array_key_exists('is_featured', $data) ? ! empty($data['is_featured']) : (bool) $guide->is_featured,
            'meta_title' => $this->nullableTrim($data['meta_title'] ?? null),
            'meta_description' => $this->nullableTrim($data['meta_description'] ?? null),
            'focus_keywords' => $this->nullableTrim($data['focus_keywords'] ?? null),
            'seo_robots' => $this->nullableTrim($data['seo_robots'] ?? null),
            'canonical_url' => $this->nullableTrim($data['canonical_url'] ?? null),
            'og_title' => $this->nullableTrim($data['og_title'] ?? null),
            'og_description' => $this->nullableTrim($data['og_description'] ?? null),
            'og_image' => $this->nullableTrim($data['og_image'] ?? null),
            'schema_type' => $this->nullableTrim($data['schema_type'] ?? null) ?? ($guide->schema_type ?: 'TechArticle'),
            'published_at' => $publishedAt,
        ]);

        $scoreResult = $this->scorer->score($guide);
        $guide->update(['seo_score' => $scoreResult['score']]);

        $submittedTranslations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $this->syncAllTranslations($guide, $submittedTranslations, $data, $status, $wasPublished);

        if (Guide::hasTranslationsTable()) {
            $guide->load('translations');
        }

        if (
            $wasPublished
            && $status === Guide::STATUS_PUBLISHED
            && $oldSlug !== ''
            && $oldSlug !== $slug
            && $this->seo->isModuleEnabled('seo_mod_auto_redirect_slug')
            && SeoRedirect::ensureTableExists()
        ) {
            $oldPath = '/panduan/' . ltrim($oldSlug, '/');
            $newPath = '/panduan/' . ltrim($slug, '/');
            if (! SeoRedirect::isProtectedPath($oldPath)) {
                SeoRedirect::query()->updateOrCreate(
                    ['source_path' => $oldPath, 'match_type' => SeoRedirect::MATCH_EXACT],
                    [
                        'destination_url' => $newPath,
                        'status_code' => 301,
                        'is_active' => true,
                        'notes' => 'Auto-Redirect saat slug Panduan #' . $guide->id . ' berubah',
                    ]
                );
            }
        }

        if ($status === Guide::STATUS_PUBLISHED) {
            if ($triggerBackgroundAi) {
                $this->dispatchMissingTranslationsIfEnabled($guide);
            }
            $this->safeAutoPing($guide);
        }

        return $guide->fresh(['category', 'translations']) ?? $guide;
    }

    /**
     * Synchronize all 9 non-default language translations (en, ja, ar, es, zh, de, fr, pt, ko).
     *
     * @param  array<string, mixed>  $submittedMap
     * @param  array<string, mixed>  $legacyData
     */
    public function syncAllTranslations(
        Guide $guide,
        array $submittedMap,
        array $legacyData,
        string $status,
        bool $wasPublished,
    ): void {
        if (! Schema::hasTable('guide_translations')) {
            return;
        }

        $prefixedLocales = locale_manager()->prefixedLocales();

        foreach ($prefixedLocales as $locale) {
            $row = is_array($submittedMap[$locale] ?? null) ? $submittedMap[$locale] : [];

            if ($locale === 'en') {
                $legacyFields = [
                    'title' => 'en_title',
                    'slug' => 'en_slug',
                    'excerpt' => 'en_excerpt',
                    'content_html' => 'en_content_html',
                    'author_role' => 'en_author_role',
                    'image_alt' => 'en_image_alt',
                    'meta_title' => 'en_meta_title',
                    'meta_description' => 'en_meta_description',
                    'focus_keywords' => 'en_focus_keywords',
                    'og_title' => 'en_og_title',
                    'og_description' => 'en_og_description',
                ];
                foreach ($legacyFields as $field => $legacyKey) {
                    if (trim((string) ($row[$field] ?? '')) === '' && trim((string) ($legacyData[$legacyKey] ?? '')) !== '') {
                        $row[$field] = $legacyData[$legacyKey];
                    }
                }
            }

            if ((string) ($row['delete'] ?? '0') === '1') {
                GuideTranslation::query()
                    ->where('guide_id', $guide->id)
                    ->where('locale', $locale)
                    ->delete();

                continue;
            }

            $locTitle = trim((string) ($row['title'] ?? ''));
            $locRawHtml = (string) ($row['content_html'] ?? '');
            $hasContent = trim(strip_tags($locRawHtml)) !== '';

            if ($locTitle === '' && ! $hasContent) {
                continue;
            }

            $existing = GuideTranslation::query()
                ->where('guide_id', $guide->id)
                ->where('locale', $locale)
                ->first();
            $oldLocSlug = (string) ($existing?->slug ?? '');

            $effectiveTitle = $locTitle !== '' ? $locTitle : (string) $guide->title;
            $slugInput = trim((string) ($row['slug'] ?? ''));
            $slugCandidate = $slugInput !== '' ? $slugInput : $effectiveTitle;
            if (Guide::sanitizeLocalizedSlug($slugCandidate, $locale) === '') {
                $slugCandidate = (string) $guide->slug . '-' . $locale;
            }
            $locSlug = Guide::generateUniqueTranslationSlug($slugCandidate, $locale, $guide->id);
            $locHtml = $hasContent ? $this->sanitizer->sanitize($locRawHtml) : '<p>' . e($effectiveTitle) . '</p>';
            $locExcerpt = trim((string) ($row['excerpt'] ?? ''));
            if ($locExcerpt === '') {
                $locExcerpt = Str::limit(trim(strip_tags($locHtml)) ?: (string) $guide->excerpt, 240);
            }

            GuideTranslation::query()->updateOrCreate(
                ['guide_id' => $guide->id, 'locale' => $locale],
                [
                    'title' => Str::limit($effectiveTitle, 200, ''),
                    'slug' => $locSlug,
                    'excerpt' => Str::limit($locExcerpt, 600, ''),
                    'content_html' => $locHtml,
                    'author_role' => $this->nullableTrim($row['author_role'] ?? null),
                    'image_alt' => $this->nullableTrim($row['image_alt'] ?? null) ?? Str::limit($effectiveTitle, 200, ''),
                    'meta_title' => $this->nullableTrim($row['meta_title'] ?? null),
                    'meta_description' => $this->nullableTrim($row['meta_description'] ?? null),
                    'focus_keywords' => $this->nullableTrim($row['focus_keywords'] ?? null),
                    'og_title' => $this->nullableTrim($row['og_title'] ?? null),
                    'og_description' => $this->nullableTrim($row['og_description'] ?? null),
                ]
            );

            if (
                $wasPublished
                && $status === Guide::STATUS_PUBLISHED
                && $oldLocSlug !== ''
                && $oldLocSlug !== $locSlug
                && $this->seo->isModuleEnabled('seo_mod_auto_redirect_slug')
                && SeoRedirect::ensureTableExists()
            ) {
                $oldPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $oldLocSlug], $locale, false));
                $newPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $locSlug], $locale, false));
                if (! SeoRedirect::isProtectedPath($oldPath)) {
                    SeoRedirect::query()->updateOrCreate(
                        ['source_path' => $oldPath, 'match_type' => SeoRedirect::MATCH_EXACT],
                        [
                            'destination_url' => $newPath,
                            'status_code' => 301,
                            'is_active' => true,
                            'notes' => 'Auto-Redirect saat slug Panduan ' . strtoupper($locale) . ' #' . $guide->id . ' berubah',
                        ]
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, string>  $t
     */
    public function persistTranslation(Guide $guide, string $locale, array $t): bool
    {
        if (! Schema::hasTable('guide_translations')) {
            return false;
        }

        $title = trim((string) ($t['title'] ?? ''));
        $html = trim((string) ($t['content_html'] ?? ''));
        if ($title === '' || trim(strip_tags($html)) === '') {
            return false;
        }

        $cleanHtml = $this->sanitizer->sanitize($html);
        if (trim(strip_tags($cleanHtml)) === '') {
            return false;
        }

        $existing = GuideTranslation::query()
            ->where('guide_id', $guide->id)
            ->where('locale', $locale)
            ->first();
        $oldLocSlug = (string) ($existing?->slug ?? '');

        $slugCandidate = trim((string) ($t['slug'] ?? ''));
        if ($slugCandidate === '' || Guide::sanitizeLocalizedSlug($slugCandidate, $locale) === '') {
            $slugCandidate = $title;
        }
        if (Guide::sanitizeLocalizedSlug($slugCandidate, $locale) === '') {
            $slugCandidate = (string) $guide->slug . '-' . $locale;
        }
        $uniqueSlug = Guide::generateUniqueTranslationSlug($slugCandidate, $locale, $guide->id);

        $excerpt = trim((string) ($t['excerpt'] ?? ''));
        if ($excerpt === '') {
            $excerpt = Str::limit(trim(strip_tags($cleanHtml)), 240);
        }

        $nullable = static fn (string $key, int $max): ?string => trim((string) ($t[$key] ?? '')) !== ''
            ? Str::limit(trim((string) $t[$key]), $max, '')
            : null;

        GuideTranslation::query()->updateOrCreate(
            ['guide_id' => $guide->id, 'locale' => $locale],
            [
                'title' => Str::limit($title, 200, ''),
                'slug' => $uniqueSlug,
                'excerpt' => Str::limit($excerpt, 600, ''),
                'content_html' => $cleanHtml,
                'author_role' => $nullable('author_role', 120),
                'image_alt' => $nullable('image_alt', 200) ?? Str::limit($title, 200, ''),
                'meta_title' => $nullable('meta_title', 200),
                'meta_description' => $nullable('meta_description', 320),
                'focus_keywords' => $nullable('focus_keywords', 255),
                'og_title' => $nullable('og_title', 200),
                'og_description' => $nullable('og_description', 320),
            ]
        );

        $guide->touch();

        if (
            $guide->status === Guide::STATUS_PUBLISHED
            && $oldLocSlug !== ''
            && $oldLocSlug !== $uniqueSlug
            && $this->seo->isModuleEnabled('seo_mod_auto_redirect_slug')
            && SeoRedirect::ensureTableExists()
        ) {
            $oldPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $oldLocSlug], $locale, false));
            $newPath = rawurldecode(locale_manager()->route('docs.show', ['slug' => $uniqueSlug], $locale, false));
            if (! SeoRedirect::isProtectedPath($oldPath)) {
                SeoRedirect::query()->updateOrCreate(
                    ['source_path' => $oldPath, 'match_type' => SeoRedirect::MATCH_EXACT],
                    [
                        'destination_url' => $newPath,
                        'status_code' => 301,
                        'is_active' => true,
                        'notes' => 'Auto-Redirect saat slug Panduan ' . strtoupper($locale) . ' #' . $guide->id . ' berubah',
                    ]
                );
            }
        }

        return true;
    }

    public function dispatchMissingTranslationsIfEnabled(Guide $guide): void
    {
        try {
            $ai = app(AiTranslatorService::class);
            if (! $ai->isAutoBackgroundEnabled() || ! $ai->isConfigured()) {
                return;
            }

            $missing = false;
            foreach (locale_manager()->prefixedLocales() as $loc) {
                if (! $guide->hasCompleteTranslation($loc)) {
                    $missing = true;
                    break;
                }
            }

            if (! $missing) {
                return;
            }

            if (config('queue.default') === 'sync' && ! app()->runningUnitTests()) {
                TranslateMissingGuideLocalesJob::dispatchAfterResponse($guide->id, 9, false);
            } else {
                TranslateMissingGuideLocalesJob::dispatch($guide->id, 9, false);
            }
        } catch (\Throwable) {
            // Non-blocking background dispatch must never abort guide save.
        }
    }

    public function resolvePublishedAt(mixed $input, string $status, ?Carbon $existing): ?Carbon
    {
        if (is_string($input) && trim($input) !== '') {
            return Carbon::parse($input);
        }

        if ($status === Guide::STATUS_PUBLISHED) {
            return $existing ?? now();
        }

        return $existing;
    }

    public function resolveAvatar(?string $avatar): string
    {
        $trimmed = trim((string) ($avatar ?? ''));
        if ($trimmed !== '' && array_key_exists($trimmed, Guide::PRESET_AVATARS)) {
            return $trimmed;
        }

        return 'images/avatars/avatar-1.svg';
    }

    public function resolvePresetOrExistingMediaPath(?string $submitted, ?string $fallback): ?string
    {
        $clean = trim((string) ($submitted ?? ''));
        if ($clean === '') {
            return $fallback;
        }

        if (array_key_exists($clean, Guide::PRESET_IMAGES)) {
            return $clean;
        }

        if (str_starts_with($clean, 'guide_media:')) {
            $filename = substr($clean, strlen('guide_media:'));
            if ($filename !== '' && preg_match('/^[a-zA-Z0-9._-]+$/', $filename) === 1 && Storage::disk('guide_media')->exists($filename)) {
                return $clean;
            }
        }

        return $fallback;
    }

    public function safeAutoPing(Guide $guide): void
    {
        try {
            $this->seo->autoPingGuideIfEnabled($guide);
        } catch (\Throwable) {
            // Non-blocking IndexNow ping must never abort guide save.
        }
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
