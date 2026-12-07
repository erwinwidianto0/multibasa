<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Guide;
use App\Models\GuideTranslation;
use App\Services\Ai\AiTranslatorService;
use App\Services\GuideHtmlSanitizer;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TranslateMissingGuideLocalesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly ?int $guideId = null,
        public readonly int $maxPairs = 18,
        public readonly bool $force = false,
    ) {}

    public function handle(
        AiTranslatorService $ai,
        GuideHtmlSanitizer $sanitizer,
        SeoSettingsService $seo,
    ): array {
        if (! $ai->isConfigured() || ! Guide::hasTranslationsTable()) {
            return ['translated' => 0, 'failed' => 0, 'skipped' => 'not_configured'];
        }

        if (! $this->force && ! $ai->isAutoBackgroundEnabled()) {
            return ['translated' => 0, 'failed' => 0, 'skipped' => 'disabled'];
        }

        $lockKey = 'mlbs_bg_ai_translate_' . ($this->guideId ?? 'all');
        $lock = Cache::lock($lockKey, 300);
        if (! $lock->get()) {
            return ['translated' => 0, 'failed' => 0, 'skipped' => 'locked'];
        }

        $translated = 0;
        $failed = 0;
        $errors = [];

        try {
            @set_time_limit(300);

            $query = Guide::published()->with('translations')->orderByDesc('published_at')->orderByDesc('id');
            if ($this->guideId !== null) {
                $query->where('id', $this->guideId);
            }

            $guides = $query->get();
            $targetLocales = locale_manager()->translationTargetLocales();

            foreach ($guides as $guide) {
                if (! $guide->hasCompleteTranslation('id')) {
                    continue;
                }

                $guideUpdated = false;
                foreach ($targetLocales as $locale) {
                    if ($translated + $failed >= $this->maxPairs) {
                        break 2;
                    }

                    if ($guide->hasCompleteTranslation($locale) && ! Guide::needsSlugTranslation($guide, $locale)) {
                        continue;
                    }

                    try {
                        $res = $ai->translateGuidePayload([
                            'title' => (string) $guide->title,
                            'slug' => (string) $guide->slug,
                            'excerpt' => (string) $guide->excerpt,
                            'content_html' => (string) $guide->content_html,
                            'meta_title' => (string) ($guide->meta_title ?? ''),
                            'meta_description' => (string) ($guide->meta_description ?? ''),
                            'focus_keywords' => (string) ($guide->focus_keywords ?? ''),
                            'image_alt' => (string) ($guide->image_alt ?? ''),
                            'author_role' => (string) ($guide->author_role ?? ''),
                            'og_title' => (string) ($guide->og_title ?? ''),
                            'og_description' => (string) ($guide->og_description ?? ''),
                        ], $locale, 'id');

                        $tr = $res['translation'];
                        $slugCandidate = trim((string) ($tr['slug'] ?? ''));
                        if ($slugCandidate === '' || Guide::sanitizeLocalizedSlug($slugCandidate, $locale) === '') {
                            $slugCandidate = Guide::sanitizeLocalizedSlug((string) ($tr['title'] ?? ''), $locale);
                        }
                        if ($slugCandidate === '') {
                            $slugCandidate = Str::slug((string) ($guide->slug ?: $guide->title)) . '-' . $locale;
                        }
                        $uniqueSlug = Guide::generateUniqueTranslationSlug($slugCandidate, $locale, $guide->id);

                        $cleanHtml = $sanitizer->sanitize((string) ($tr['content_html'] ?? ''));
                        if (trim(strip_tags($cleanHtml)) === '') {
                            throw new \RuntimeException('Sanitized HTML became empty for ' . $locale);
                        }

                        $excerpt = trim((string) ($tr['excerpt'] ?? ''));
                        if ($excerpt === '') {
                            $excerpt = Str::limit(trim(strip_tags($cleanHtml)), 240);
                        }

                        $nullable = static fn (string $k, int $max): ?string => trim((string) ($tr[$k] ?? '')) !== ''
                            ? Str::limit(trim((string) $tr[$k]), $max, '')
                            : null;

                        GuideTranslation::query()->updateOrCreate(
                            ['guide_id' => $guide->id, 'locale' => $locale],
                            [
                                'title' => Str::limit(trim((string) $tr['title']), 200, ''),
                                'slug' => $uniqueSlug,
                                'excerpt' => Str::limit($excerpt, 600, ''),
                                'content_html' => $cleanHtml,
                                'author_role' => $nullable('author_role', 120),
                                'image_alt' => $nullable('image_alt', 200) ?? Str::limit(trim((string) $tr['title']), 200, ''),
                                'meta_title' => $nullable('meta_title', 200),
                                'meta_description' => $nullable('meta_description', 320),
                                'focus_keywords' => $nullable('focus_keywords', 255),
                                'og_title' => $nullable('og_title', 200),
                                'og_description' => $nullable('og_description', 320),
                            ]
                        );

                        $translated++;
                        $guideUpdated = true;
                    } catch (\Throwable $e) {
                        $failed++;
                        $errors[] = "Guide #{$guide->id} [{$locale}]: " . Str::limit($e->getMessage(), 180);
                        Log::warning('Background AI translation failed', [
                            'guide_id' => $guide->id,
                            'locale' => $locale,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                if ($guideUpdated) {
                    $guide->touch();
                    $guide->load('translations');
                    try {
                        $seo->autoPingGuideIfEnabled($guide);
                    } catch (\Throwable) {
                        // Non-blocking IndexNow ping
                    }
                }
            }

            $ai->recordBackgroundRunSummary([
                'at' => now()->toIso8601String(),
                'translated' => $translated,
                'failed' => $failed,
                'last_error' => $errors[0] ?? null,
            ]);

            return ['translated' => $translated, 'failed' => $failed];
        } finally {
            $lock->release();
        }
    }
}
