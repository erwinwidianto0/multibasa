<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Guide;
use App\Models\SiteSetting;
use App\Services\GuideHtmlSanitizer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiTranslatorService
{
    public const SETTING_PROVIDER = 'ai_translator_provider';
    public const SETTING_API_KEY = 'ai_translator_api_key_enc';
    public const SETTING_MODEL = 'ai_translator_model';
    public const SETTING_ENDPOINT = 'ai_translator_endpoint';
    public const SETTING_TONE = 'ai_translator_tone';
    public const SETTING_AUTO_SLUG = 'ai_translator_auto_slug';
    public const SETTING_GLOSSARY = 'ai_translator_glossary';
    public const SETTING_AUTO_BG_ENABLED = 'ai_translator_auto_bg_enabled';
    public const SETTING_AUTO_BG_LAST_RUN = 'ai_translator_auto_bg_last_run';
    public const SETTING_FAILOVER_ENABLED = 'ai_translator_failover_enabled';
    public const SETTING_PROVIDER_PROFILES = 'ai_translator_provider_profiles';

    /** Max characters of HTML sent per AI request (fewer, larger requests = fewer free-tier RPM hits). */
    public const CONTENT_CHUNK_CHARS = 12000;

    /** Longest wait we do inline for Google's retryDelay before failing over to another model. */
    public const MAX_INLINE_WAIT_SECONDS = 20;

    /**
     * Free-tier Gemini text models (official pricing page: "Free of charge"), in fallback order.
     * Quotas are per model, so failing over usually finds remaining free capacity.
     */
    public const GEMINI_FREE_FALLBACK_CHAIN = [
        'gemini-4-hydrogen',
        'gemini-3.8-flash',
        'gemini-3.5-flash-lite',
        'gemini-3.1-flash-lite',
    ];

    /** Official pricing page: "not available on the Free tier". */
    public const GEMINI_PAID_ONLY_MODELS = [
        'gemini-4-neon',
        'gemini-4-carbon',
        'gemini-4-argon',
        'gemini-pro-latest',
        'gemini-3.1-pro-preview',
    ];

    /** Model that actually answered the last Gemini request (may differ from the configured one after failover). */
    private ?string $lastUsedModel = null;

    /** Provider slug & label that actually answered the last request (may differ after cross-provider failover). */
    private ?string $lastUsedProvider = null;

    private ?string $lastUsedProviderLabel = null;

    /** @var array{status: int, message: string, model: string, retry_after: ?int}|null */
    private ?array $lastGeminiFailure = null;

    /**
     * Supported BYOK AI providers & official model presets (aligned with MultiBasa WP plugin).
     *
     * @return array<string, array{label: string, default_model: string, models: array<string, string>, requires_key: bool, supports_endpoint: bool, endpoint_placeholder: string}>
     */
    public static function providers(): array
    {
        return [
            'gemini' => [
                'label' => 'Google Gemini (AI Studio)',
                'default_model' => 'gemini-4-hydrogen',
                'models' => [
                    'gemini-4-hydrogen' => 'Gemini 4 Hydrogen · Free tier ✓ (Recommended)',
                    'gemini-3.8-flash' => 'Gemini 3.8 Flash · Free tier ✓',
                    'gemini-3.6-flash' => 'Gemini 3.6 Flash · Free tier ✓',
                    'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite · Free tier ✓ (Fastest)',
                    'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite · Free tier ✓',
                    'gemini-flash-latest' => 'Gemini Flash Latest (Auto Alias) · Free tier ✓',
                    'gemini-flash-lite-latest' => 'Gemini Flash-Lite Latest (Auto Alias) · Free tier ✓',
                    'gemini-4-neon' => 'Gemini 4 Neon · Paid tier only',
                    'gemini-4-carbon' => 'Gemini 4 Carbon · Paid tier only',
                    'gemini-pro-latest' => 'Gemini Pro Latest (Auto Alias) · Paid tier only',
                ],
                'requires_key' => true,
                'supports_endpoint' => false,
                'endpoint_placeholder' => 'https://generativelanguage.googleapis.com/v1/interactions',
            ],
            'openai' => [
                'label' => 'OpenAI (GPT)',
                'default_model' => 'gpt-4o-mini',
                'models' => [
                    'gpt-4o-mini' => 'GPT-4o Mini (Fast & Cost-Effective)',
                    'gpt-4.1-mini' => 'GPT-4.1 Mini',
                    'gpt-4o' => 'GPT-4o (High Quality)',
                    'gpt-4.1' => 'GPT-4.1',
                ],
                'requires_key' => true,
                'supports_endpoint' => true,
                'endpoint_placeholder' => 'https://api.openai.com/v1/chat/completions',
            ],
            'openrouter' => [
                'label' => 'OpenRouter (Multi-Model)',
                'default_model' => 'google/gemini-3.5-flash-lite',
                'models' => [
                    'google/gemini-3.5-flash-lite' => 'Google Gemini 3.5 Flash-Lite',
                    'google/gemini-3.8-flash' => 'Google Gemini 3.8 Flash',
                    'openai/gpt-4o-mini' => 'OpenAI GPT-4o Mini',
                    'anthropic/claude-3.5-haiku' => 'Anthropic Claude 3.5 Haiku',
                    'deepseek/deepseek-chat' => 'DeepSeek V3',
                ],
                'requires_key' => true,
                'supports_endpoint' => true,
                'endpoint_placeholder' => 'https://openrouter.ai/api/v1/chat/completions',
            ],
            'groq' => [
                'label' => 'Groq (Ultra-Fast LPU)',
                'default_model' => 'llama-3.3-70b-versatile',
                'models' => [
                    'llama-3.3-70b-versatile' => 'Llama 3.3 70B Versatile',
                    'meta-llama/llama-4-scout-17b-16e-instruct' => 'Llama 4 Scout 17B',
                ],
                'requires_key' => true,
                'supports_endpoint' => true,
                'endpoint_placeholder' => 'https://api.groq.com/openai/v1/chat/completions',
            ],
            'deepl' => [
                'label' => 'DeepL API (Free & Pro)',
                'default_model' => 'deepl-default',
                'models' => [
                    'deepl-default' => 'DeepL Auto (Free :fx / Pro)',
                ],
                'requires_key' => true,
                'supports_endpoint' => false,
                'endpoint_placeholder' => 'https://api-free.deepl.com/v2/translate',
            ],
            'libretranslate' => [
                'label' => 'LibreTranslate (Self-Hosted)',
                'default_model' => 'libretranslate',
                'models' => [
                    'libretranslate' => 'LibreTranslate Default',
                ],
                'requires_key' => false,
                'supports_endpoint' => true,
                'endpoint_placeholder' => 'https://translate.yourdomain.com/translate',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function tones(): array
    {
        return [
            'professional' => 'Professional SaaS / Documentation',
            'friendly' => 'Friendly & Conversational',
            'technical' => 'Technical & Developer-Focused',
            'concise' => 'Concise & Direct',
        ];
    }

    public function getPublicSettings(): array
    {
        $providers = self::providers();
        $provider = (string) SiteSetting::get(self::SETTING_PROVIDER, 'gemini');
        if (! isset($providers[$provider])) {
            $provider = 'gemini';
        }

        $model = trim((string) SiteSetting::get(self::SETTING_MODEL, ''));
        if ($model === '') {
            $model = $providers[$provider]['default_model'];
        }

        $endpoint = trim((string) SiteSetting::get(self::SETTING_ENDPOINT, ''));
        $tone = (string) SiteSetting::get(self::SETTING_TONE, 'professional');
        if (! array_key_exists($tone, self::tones())) {
            $tone = 'professional';
        }

        $autoSlug = (string) SiteSetting::get(self::SETTING_AUTO_SLUG, '1') !== '0';
        $autoBgEnabled = (string) SiteSetting::get(self::SETTING_AUTO_BG_ENABLED, '0') === '1';
        $failoverEnabled = (string) SiteSetting::get(self::SETTING_FAILOVER_ENABLED, '1') !== '0';
        $lastRunRaw = (string) SiteSetting::get(self::SETTING_AUTO_BG_LAST_RUN, '');
        $lastRun = $lastRunRaw !== '' ? json_decode($lastRunRaw, true) : null;
        $glossary = (string) SiteSetting::get(
            self::SETTING_GLOSSARY,
            "MultiBasa\nWordPress\nWooCommerce\nElementor\nBYOK\nHPOS\nJSON-LD\nhreflang"
        );

        $rawKey = $this->getDecryptedApiKey($provider);
        $hasKey = $rawKey !== '';
        $requiresKey = (bool) ($providers[$provider]['requires_key'] ?? true);
        $primaryConfigured = $requiresKey ? $hasKey : ($endpoint !== '');

        $publicProfiles = $this->getPublicProfiles($provider, $model, $endpoint, $rawKey);
        $anyProfileConfigured = false;
        foreach ($publicProfiles as $prof) {
            if (! empty($prof['enabled']) && ! empty($prof['is_configured'])) {
                $anyProfileConfigured = true;
                break;
            }
        }

        $baseCfg = [
            'provider' => $provider,
            'provider_label' => $providers[$provider]['label'],
            'model' => $model,
            'endpoint' => $endpoint,
            'tone' => $tone,
            'auto_slug' => $autoSlug,
            'auto_bg_enabled' => $autoBgEnabled,
            'failover_enabled' => $failoverEnabled,
            'auto_bg_last_run' => is_array($lastRun) ? $lastRun : null,
            'glossary' => $glossary,
            'has_api_key' => $hasKey,
            'masked_api_key' => $this->maskKey($rawKey),
            'is_configured' => $primaryConfigured || ($failoverEnabled && $anyProfileConfigured),
            'profiles' => $publicProfiles,
        ];

        $chain = $this->getFailoverChain($baseCfg);
        $baseCfg['failover_chain'] = array_map(static fn (array $item): array => [
            'provider' => $item['provider'],
            'provider_label' => $item['provider_label'],
            'model' => $item['model'],
        ], $chain);

        return $baseCfg;
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->getPublicSettings()['is_configured'] ?? false);
    }

    public function isAutoBackgroundEnabled(): bool
    {
        return (string) SiteSetting::get(self::SETTING_AUTO_BG_ENABLED, '0') === '1';
    }

    /**
     * Count published guides and how many target-locale translations are still missing or incomplete.
     *
     * @return array{guides_total: int, total_pairs: int, completed_pairs: int, missing_pairs: int}
     */
    public function getMissingTranslationsStats(): array
    {
        $locales = locale_manager()->translationTargetLocales();
        $perGuide = count($locales);
        if ($perGuide === 0 || ! \App\Models\Guide::hasTranslationsTable()) {
            return ['guides_total' => 0, 'total_pairs' => 0, 'completed_pairs' => 0, 'missing_pairs' => 0];
        }

        $guides = \App\Models\Guide::published()->with('translations')->get();
        $totalPairs = $guides->count() * $perGuide;
        $completed = 0;

        foreach ($guides as $guide) {
            foreach ($locales as $loc) {
                if ($guide->hasCompleteTranslation($loc)) {
                    $completed++;
                }
            }
        }

        return [
            'guides_total' => $guides->count(),
            'total_pairs' => $totalPairs,
            'completed_pairs' => $completed,
            'missing_pairs' => max(0, $totalPairs - $completed),
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public function recordBackgroundRunSummary(array $summary): void
    {
        SiteSetting::set(
            self::SETTING_AUTO_BG_LAST_RUN,
            (string) json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveSettings(array $input): void
    {
        $providers = self::providers();
        $provider = strtolower(trim((string) ($input['provider'] ?? 'gemini')));
        if (! isset($providers[$provider])) {
            $provider = 'gemini';
        }

        $model = trim((string) ($input['custom_model'] ?? '')) !== ''
            ? trim((string) $input['custom_model'])
            : trim((string) ($input['model'] ?? ''));
        if ($model === '') {
            $model = $providers[$provider]['default_model'];
        }

        $endpoint = trim((string) ($input['endpoint'] ?? ''));
        if ($endpoint !== '') {
            $this->assertSafeEndpointUrl($endpoint);
        }

        $tone = strtolower(trim((string) ($input['tone'] ?? 'professional')));
        if (! array_key_exists($tone, self::tones())) {
            $tone = 'professional';
        }

        $autoSlug = ! empty($input['auto_slug']) ? '1' : '0';
        $autoBgEnabled = array_key_exists('auto_bg_enabled', $input)
            ? (! empty($input['auto_bg_enabled']) ? '1' : '0')
            : (string) SiteSetting::get(self::SETTING_AUTO_BG_ENABLED, '0');
        $failoverEnabled = array_key_exists('failover_enabled', $input)
            ? (! empty($input['failover_enabled']) ? '1' : '0')
            : (string) SiteSetting::get(self::SETTING_FAILOVER_ENABLED, '1');
        $glossary = trim((string) ($input['glossary'] ?? ''));

        SiteSetting::set(self::SETTING_PROVIDER, $provider);
        SiteSetting::set(self::SETTING_MODEL, $model);
        SiteSetting::set(self::SETTING_ENDPOINT, $endpoint !== '' ? $endpoint : null);
        SiteSetting::set(self::SETTING_TONE, $tone);
        SiteSetting::set(self::SETTING_AUTO_SLUG, $autoSlug);
        SiteSetting::set(self::SETTING_AUTO_BG_ENABLED, $autoBgEnabled);
        SiteSetting::set(self::SETTING_FAILOVER_ENABLED, $failoverEnabled);
        SiteSetting::set(self::SETTING_GLOSSARY, $glossary !== '' ? $glossary : null);

        if (! empty($input['clear_api_key'])) {
            SiteSetting::set(self::SETTING_API_KEY, null);
        } else {
            $newKey = trim((string) ($input['api_key'] ?? ''));
            if ($newKey !== '') {
                SiteSetting::set(self::SETTING_API_KEY, Crypt::encryptString($newKey));
            }
        }

        // Sync primary provider + any submitted multi-provider failover profiles.
        $storedProfiles = $this->getStoredProfilesRaw();
        $submittedProfiles = is_array($input['profiles'] ?? null) ? $input['profiles'] : [];
        $defaultPriority = 1;

        foreach ($providers as $pKey => $pMeta) {
            $existing = is_array($storedProfiles[$pKey] ?? null) ? $storedProfiles[$pKey] : [];
            $sub = is_array($submittedProfiles[$pKey] ?? null) ? $submittedProfiles[$pKey] : [];

            $pModel = trim((string) ($sub['model'] ?? ($existing['model'] ?? $pMeta['default_model'])));
            if ($pModel === '') {
                $pModel = $pMeta['default_model'];
            }

            $pEndpoint = trim((string) ($sub['endpoint'] ?? ($existing['endpoint'] ?? '')));
            if ($pEndpoint !== '') {
                $this->assertSafeEndpointUrl($pEndpoint);
            }

            $pEnabled = array_key_exists('enabled', $sub)
                ? ! empty($sub['enabled'])
                : (bool) ($existing['enabled'] ?? true);

            $pPriority = isset($sub['priority']) && is_numeric($sub['priority'])
                ? max(1, min(99, (int) $sub['priority']))
                : (int) ($existing['priority'] ?? $defaultPriority);

            $pEncKey = (string) ($existing['api_key_enc'] ?? '');
            if (! empty($sub['clear_api_key'])) {
                $pEncKey = '';
            } else {
                $subNewKey = trim((string) ($sub['api_key'] ?? ''));
                if ($subNewKey !== '') {
                    $pEncKey = Crypt::encryptString($subNewKey);
                }
            }

            // Keep primary provider profile synchronized with top-level primary fields.
            if ($pKey === $provider) {
                $pModel = $model;
                $pEndpoint = $endpoint;
                if (! empty($input['clear_api_key'])) {
                    $pEncKey = '';
                } elseif (trim((string) ($input['api_key'] ?? '')) !== '') {
                    $pEncKey = (string) SiteSetting::get(self::SETTING_API_KEY, '');
                } elseif ($pEncKey === '' && (string) SiteSetting::get(self::SETTING_API_KEY, '') !== '') {
                    $pEncKey = (string) SiteSetting::get(self::SETTING_API_KEY, '');
                }
            }

            $storedProfiles[$pKey] = [
                'model' => $pModel,
                'endpoint' => $pEndpoint,
                'api_key_enc' => $pEncKey,
                'enabled' => $pEnabled,
                'priority' => $pPriority,
            ];
            $defaultPriority++;
        }

        SiteSetting::set(
            self::SETTING_PROVIDER_PROFILES,
            (string) json_encode($storedProfiles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Test live AI API connectivity using a minimal 1-phrase translation.
     *
     * @return array{ok: bool, provider: string, model: string, sample: string, latency_ms: int, error?: string}
     */
    public function testConnection(): array
    {
        $cfg = $this->getPublicSettings();
        $started = microtime(true);

        if (! $cfg['is_configured']) {
            return [
                'ok' => false,
                'provider' => $cfg['provider'],
                'model' => $cfg['model'],
                'sample' => '',
                'latency_ms' => 0,
                'error' => __('admin_ai.err_not_configured'),
            ];
        }

        try {
            $this->lastUsedModel = null;
            $this->lastUsedProvider = null;
            $this->lastUsedProviderLabel = null;
            $translated = $this->translateWithRetry(
                ['ping' => 'Halo, koneksi AI MultiBasa berhasil.'],
                'en',
                'id',
                $cfg,
                []
            );
            $latency = (int) round((microtime(true) - $started) * 1000);
            $sample = trim((string) ($translated['ping'] ?? ''));
            if ($sample === '') {
                throw new \RuntimeException('Empty translation response from AI provider.');
            }

            $usedProvider = $this->lastUsedProvider ?? $cfg['provider'];
            $usedProviderLabel = $this->lastUsedProviderLabel ?? $cfg['provider_label'];
            $usedModel = $this->lastUsedModel ?? $cfg['model'];

            return [
                'ok' => true,
                'provider' => $usedProviderLabel,
                'provider_key' => $usedProvider,
                'configured_provider' => $cfg['provider'],
                'model' => $usedModel,
                'configured_model' => $cfg['model'],
                'fallback_used' => ($usedProvider !== $cfg['provider']) || ($usedModel !== $cfg['model']),
                'sample' => $sample,
                'latency_ms' => $latency,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'provider' => $cfg['provider_label'],
                'model' => $cfg['model'],
                'sample' => '',
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Translate a full Guide CMS payload into a target locale while preserving HTML tags & code blocks.
     *
     * @param  array<string, string>  $sourceFields
     * @return array{translation: array<string, string>, provider: string, model: string, latency_ms: int}
     */
    public function translateGuidePayload(array $sourceFields, string $targetLocale, string $sourceLocale = 'id'): array
    {
        $cfg = $this->getPublicSettings();
        if (! $cfg['is_configured']) {
            throw new \RuntimeException((string) __('admin_ai.err_not_configured'));
        }

        $target = locale_manager()->normalize($targetLocale);
        if ($target === $sourceLocale) {
            throw new \RuntimeException('Target language must differ from source language.');
        }

        $started = microtime(true);
        $this->lastUsedModel = null;
        $this->lastUsedProvider = null;
        $this->lastUsedProviderLabel = null;
        $rawHtml = (string) ($sourceFields['content_html'] ?? '');
        [$shieldedHtml, $codeTokens] = $this->shieldCodeBlocks($rawHtml);

        $metaFields = [];
        foreach (['title', 'excerpt', 'meta_title', 'meta_description', 'focus_keywords', 'image_alt', 'author_role', 'og_title', 'og_description'] as $key) {
            $val = trim((string) ($sourceFields[$key] ?? ''));
            if ($val !== '') {
                $metaFields[$key] = $val;
            }
        }
        if ($cfg['auto_slug'] && ! empty($metaFields['title'])) {
            $metaFields['slug_hint'] = (string) (($sourceFields['slug'] ?? '') ?: $metaFields['title']);
        }

        $hasContent = trim(strip_tags($rawHtml)) !== '' || $codeTokens !== [];
        $contentChunks = $hasContent ? $this->splitHtmlIntoChunks($shieldedHtml, self::CONTENT_CHUNK_CHARS) : [];

        if ($metaFields === [] && $contentChunks === []) {
            throw new \RuntimeException((string) __('admin_ai.err_empty_source'));
        }

        // Short guides: translate metadata + content in ONE request. Long guides: metadata first, then content chunks.
        $translated = [];
        $translatedChunks = [];
        if (count($contentChunks) === 1 && mb_strlen($contentChunks[0]) <= self::CONTENT_CHUNK_CHARS) {
            $payload = $metaFields + ['content_html' => $contentChunks[0]];
            $translated = $this->translateWithRetry($payload, $target, $sourceLocale, $cfg, $codeTokens);
            $translatedChunks[] = (string) ($translated['content_html'] ?? '');
        } else {
            if ($metaFields !== []) {
                $translated = $this->translateWithRetry($metaFields, $target, $sourceLocale, $cfg, []);
            }
            foreach ($contentChunks as $chunk) {
                $out = $this->translateWithRetry(['content_html' => $chunk], $target, $sourceLocale, $cfg, $codeTokens);
                $translatedChunks[] = (string) ($out['content_html'] ?? '');
            }
        }

        $restoredHtml = '';
        if ($translatedChunks !== []) {
            $restoredHtml = $this->restoreCodeBlocks(implode("\n", $translatedChunks), $codeTokens);
            $restoredHtml = app(GuideHtmlSanitizer::class)->sanitize($restoredHtml);
        }

        $outTitle = trim((string) ($translated['title'] ?? ($sourceFields['title'] ?? '')));
        $srcSlugRaw = trim((string) ($sourceFields['slug'] ?? ''));
        $rawSlug = trim((string) ($translated['slug_hint'] ?? ''));
        if (
            $rawSlug !== ''
            && $srcSlugRaw !== ''
            && mb_strtolower($rawSlug, 'UTF-8') === mb_strtolower($srcSlugRaw, 'UTF-8')
            && $outTitle !== ''
            && mb_strtolower($outTitle, 'UTF-8') !== mb_strtolower(trim((string) ($sourceFields['title'] ?? '')), 'UTF-8')
        ) {
            $rawSlug = '';
        }

        $baseSlugCandidate = $rawSlug !== '' ? $rawSlug : ($outTitle !== '' ? $outTitle : $srcSlugRaw);
        $localizedSlug = Guide::sanitizeLocalizedSlug($baseSlugCandidate, $target, 120);
        if ($localizedSlug === '' && $outTitle !== '') {
            $localizedSlug = Guide::sanitizeLocalizedSlug($outTitle, $target, 120);
        }
        if ($localizedSlug === '') {
            $fallbackAscii = Str::slug($srcSlugRaw !== '' ? $srcSlugRaw : (string) ($sourceFields['title'] ?? 'guide'));
            $localizedSlug = ($fallbackAscii !== '' ? $fallbackAscii : 'guide') . '-' . $target;
        }

        $outExcerpt = trim((string) ($translated['excerpt'] ?? ''));
        if ($outExcerpt === '' && $restoredHtml !== '') {
            $outExcerpt = Str::limit(trim(strip_tags($restoredHtml)), 240);
        }

        $result = [
            'title' => Str::limit($outTitle, 200, ''),
            'slug' => Str::limit($localizedSlug, 180, ''),
            'excerpt' => Str::limit($outExcerpt, 600, ''),
            'content_html' => $restoredHtml,
            'meta_title' => Str::limit(trim((string) ($translated['meta_title'] ?? '')), 200, ''),
            'meta_description' => Str::limit(trim((string) ($translated['meta_description'] ?? '')), 320, ''),
            'focus_keywords' => Str::limit(trim((string) ($translated['focus_keywords'] ?? '')), 255, ''),
            'image_alt' => Str::limit(trim((string) ($translated['image_alt'] ?? $outTitle)), 200, ''),
            'author_role' => Str::limit(trim((string) ($translated['author_role'] ?? '')), 120, ''),
            'og_title' => trim((string) ($sourceFields['og_title'] ?? '')) !== ''
                ? self::trimSeoLength((string) ($translated['og_title'] ?? ''), 95)
                : '',
            'og_description' => trim((string) ($sourceFields['og_description'] ?? '')) !== ''
                ? self::trimSeoLength((string) ($translated['og_description'] ?? ''), 200)
                : '',
        ];

        $result = $this->assertSeoAndTranslationQuality($sourceFields, $result, $target);

        return [
            'translation' => $result,
            'provider' => $this->lastUsedProviderLabel ?? $cfg['provider_label'],
            'model' => $this->lastUsedModel ?? $cfg['model'],
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /**
     * Translate a Guide Category payload (name, slug, description) into one target locale.
     *
     * @param  array<string, string>  $sourceFields
     * @return array{translation: array{name: string, slug: string, description: string}, provider: string, model: string, latency_ms: int}
     */
    public function translateCategoryPayload(array $sourceFields, string $targetLocale, string $sourceLocale = 'id'): array
    {
        $cfg = $this->getPublicSettings();
        if (! $cfg['is_configured']) {
            throw new \RuntimeException((string) __('admin_ai.err_not_configured'));
        }

        $target = locale_manager()->normalize($targetLocale);
        if ($target === $sourceLocale) {
            throw new \RuntimeException('Target language must differ from source language.');
        }

        $started = microtime(true);
        $this->lastUsedModel = null;
        $this->lastUsedProvider = null;
        $this->lastUsedProviderLabel = null;

        $sourceName = trim((string) ($sourceFields['name'] ?? ''));
        $sourceDesc = trim((string) ($sourceFields['description'] ?? ''));
        $sourceSlug = trim((string) ($sourceFields['slug'] ?? ''));

        if ($sourceName === '') {
            throw new \RuntimeException((string) __('admin_ai.err_empty_source'));
        }

        $payload = ['name' => $sourceName];
        if ($sourceDesc !== '') {
            $payload['description'] = $sourceDesc;
        }
        if ($cfg['auto_slug']) {
            $payload['slug_hint'] = $sourceSlug !== '' ? $sourceSlug : $sourceName;
        }

        $translated = $this->translateWithRetry($payload, $target, $sourceLocale, $cfg, []);

        $outName = Str::limit(trim((string) ($translated['name'] ?? $sourceName)), 120, '');
        if ($outName === '') {
            $outName = Str::limit($sourceName, 120, '');
        }

        $rawSlug = trim((string) ($translated['slug_hint'] ?? ''));
        if (
            $rawSlug !== ''
            && $sourceSlug !== ''
            && mb_strtolower($rawSlug, 'UTF-8') === mb_strtolower($sourceSlug, 'UTF-8')
            && mb_strtolower($outName, 'UTF-8') !== mb_strtolower($sourceName, 'UTF-8')
        ) {
            $rawSlug = '';
        }
        $slugCandidate = $rawSlug !== '' ? $rawSlug : ($outName !== '' ? $outName : $sourceSlug);
        $localizedSlug = Guide::sanitizeLocalizedSlug($slugCandidate, $target, 100);
        if ($localizedSlug === '' && $outName !== '') {
            $localizedSlug = Guide::sanitizeLocalizedSlug($outName, $target, 100);
        }
        if ($localizedSlug === '') {
            $baseFallback = Str::slug($sourceSlug !== '' ? $sourceSlug : $sourceName);
            $localizedSlug = ($baseFallback !== '' ? $baseFallback : 'category') . '-' . $target;
        }

        $outDesc = $sourceDesc !== ''
            ? Str::limit(trim((string) ($translated['description'] ?? '')), 500, '')
            : '';

        return [
            'translation' => [
                'name' => $outName,
                'slug' => Str::limit($localizedSlug, 120, ''),
                'description' => $outDesc,
            ],
            'provider' => $this->lastUsedProviderLabel ?? $cfg['provider_label'],
            'model' => $this->lastUsedModel ?? $cfg['model'],
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /**
     * Translate global & per-page SEO meta fields (Default -> Target Locale) using the configured BYOK AI provider.
     *
     * @param  array<string, string>  $sourceFields
     * @return array{translation: array<string, string>, provider: string, model: string, latency_ms: int}
     */
    public function translateSeoMetaPayload(array $sourceFields, string $targetLocale, string $sourceLocale = 'id'): array
    {
        $cfg = $this->getPublicSettings();
        if (! $cfg['is_configured']) {
            throw new \RuntimeException((string) __('admin_ai.err_not_configured'));
        }

        $target = locale_manager()->normalize($targetLocale);
        if ($target === $sourceLocale) {
            throw new \RuntimeException('Target language must differ from source language.');
        }

        $cleanSource = [];
        foreach ($sourceFields as $key => $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                $cleanSource[(string) $key] = $trimmed;
            }
        }

        if ($cleanSource === []) {
            throw new \RuntimeException((string) __('admin_ai.err_empty_source'));
        }

        $started = microtime(true);
        $this->lastUsedModel = null;
        $this->lastUsedProvider = null;
        $this->lastUsedProviderLabel = null;

        $translated = $this->translateWithRetry($cleanSource, $target, $sourceLocale, $cfg, []);
        $result = [];
        foreach ($cleanSource as $key => $orig) {
            $val = trim((string) ($translated[$key] ?? $orig));
            $val = (string) preg_replace('/\s*[\x{2014}\x{2013}]\s*/u', ' - ', $val);
            if ($key === 'meta_title' || str_ends_with($key, '_title')) {
                $val = Str::limit($val, 70, '');
            } elseif ($key === 'meta_description' || str_ends_with($key, '_description')) {
                $val = Str::limit($val, 165, '');
            }
            $result[$key] = $val;
        }

        return [
            'translation' => $result,
            'provider' => (string) ($this->lastUsedProviderLabel ?: $this->lastUsedProvider ?: $cfg['provider']),
            'model' => (string) ($this->lastUsedModel ?: $cfg['model']),
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /**
     * Guarantee SEO completeness and reject untranslated or wrong-script AI output before saving.
     *
     * @param  array<string, string>  $sourceFields
     * @param  array<string, string>  $result
     * @return array<string, string>
     */
    public function assertSeoAndTranslationQuality(array $sourceFields, array $result, string $targetLocale): array
    {
        $outTitle = trim((string) ($result['title'] ?? ''));
        $srcTitle = trim((string) ($sourceFields['title'] ?? ''));
        $outPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($result['content_html'] ?? ''))) ?? '');
        $srcPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($sourceFields['content_html'] ?? ''))) ?? '');

        if ($outTitle === '' || trim((string) ($result['slug'] ?? '')) === '') {
            throw new \RuntimeException('AI returned an empty title or slug for ' . strtoupper($targetLocale) . '.');
        }

        if ($srcPlain !== '' && $outPlain === '' && trim((string) ($result['content_html'] ?? '')) === '') {
            throw new \RuntimeException('AI returned empty content HTML for ' . strtoupper($targetLocale) . '.');
        }

        // Reject verbatim untranslated echo when source has >= 3 words.
        $srcWords = preg_split('/\s+/', $srcTitle) ?: [];
        if (count($srcWords) >= 3 && mb_strtolower($outTitle) === mb_strtolower($srcTitle)) {
            throw new \RuntimeException('AI returned untranslated source title for ' . strtoupper($targetLocale) . '.');
        }
        if (mb_strlen($srcPlain) >= 120 && mb_strtolower($outPlain) === mb_strtolower($srcPlain)) {
            throw new \RuntimeException('AI returned untranslated source content for ' . strtoupper($targetLocale) . '.');
        }

        // Auto-repair untranslated verbatim slug echo when title itself was translated cleanly
        $outSlug = trim((string) ($result['slug'] ?? ''));
        $srcSlug = trim((string) ($sourceFields['slug'] ?? ''));
        if (
            $targetLocale !== 'id'
            && $srcSlug !== ''
            && mb_strtolower($outSlug, 'UTF-8') === mb_strtolower($srcSlug, 'UTF-8')
            && mb_strtolower($outTitle, 'UTF-8') !== mb_strtolower($srcTitle, 'UTF-8')
        ) {
            $repairedSlug = Guide::sanitizeLocalizedSlug($outTitle, $targetLocale, 120);
            if ($repairedSlug !== '') {
                $result['slug'] = $repairedSlug;
            }
        }

        // Non-Latin script verification: ensure ja/ar/zh/ko/hi/ru/th actually contains target script characters.
        $scriptPatterns = [
            'ja' => '/[\p{Hiragana}\p{Katakana}\p{Han}]/u',
            'ar' => '/\p{Arabic}/u',
            'zh' => '/\p{Han}/u',
            'ko' => '/\p{Hangul}/u',
            'hi' => '/\p{Devanagari}/u',
            'ru' => '/\p{Cyrillic}/u',
            'th' => '/\p{Thai}/u',
        ];
        if (isset($scriptPatterns[$targetLocale])) {
            $combined = $outTitle . ' ' . $outPlain;
            if (preg_match($scriptPatterns[$targetLocale], $combined) !== 1) {
                throw new \RuntimeException(
                    'AI output for ' . strtoupper($targetLocale) . ' did not contain expected native script characters.'
                );
            }
        }

        // Guarantee SEO fields are always populated and within Google SERP best-practice character limits.
        $rawMetaTitle = trim((string) ($result['meta_title'] ?? ''));
        $result['meta_title'] = self::trimSeoLength($rawMetaTitle !== '' ? $rawMetaTitle : $outTitle, 65);

        $rawMetaDesc = trim((string) ($result['meta_description'] ?? ''));
        $descBase = trim((string) ($result['excerpt'] ?? '')) !== '' ? (string) $result['excerpt'] : $outPlain;
        $result['meta_description'] = self::trimSeoLength(
            $rawMetaDesc !== '' ? $rawMetaDesc : ($descBase !== '' ? $descBase : $outTitle),
            160
        );

        $rawImgAlt = trim((string) ($result['image_alt'] ?? ''));
        $result['image_alt'] = self::trimSeoLength($rawImgAlt !== '' ? $rawImgAlt : $outTitle, 125);

        return $result;
    }

    /**
     * Clamp SEO text at a clean UTF-8 word boundary without splitting words awkwardly.
     */
    private static function trimSeoLength(string $text, int $maxChars): string
    {
        $clean = trim((string) (preg_replace('/\s+/u', ' ', $text) ?? $text));
        if ($clean === '' || $maxChars <= 0 || mb_strlen($clean) <= $maxChars) {
            return $clean;
        }

        $slice = mb_substr($clean, 0, $maxChars);
        $wordTrimmed = preg_replace('/\s+\S*$/u', '', $slice);
        if (is_string($wordTrimmed) && trim($wordTrimmed) !== '' && mb_strlen(trim($wordTrimmed)) >= (int) floor($maxChars * 0.6)) {
            return rtrim(trim($wordTrimmed), " \t\n\r\0\x0B,;:");
        }

        return rtrim(trim($slice), " \t\n\r\0\x0B,;:");
    }

    /**
     * Protect <pre> and <code> blocks with opaque tokens before AI translation.
     *
     * @return array{0: string, 1: array<string, string>}
     */
    public function shieldCodeBlocks(string $html): array
    {
        $tokens = [];
        $counter = 0;

        $shielded = preg_replace_callback(
            '/<(pre|code)\b[^>]*>.*?<\/\1>/is',
            static function (array $m) use (&$tokens, &$counter): string {
                $token = '[[MLBS_CODE_' . $counter . ']]';
                $tokens[$token] = (string) $m[0];
                $counter++;

                return $token;
            },
            $html
        );

        return [$shielded ?? $html, $tokens];
    }

    /**
     * Restore protected <pre> and <code> blocks verbatim after AI translation.
     * Tolerates whitespace the AI may inject inside the token brackets (e.g. "[[ MLBS_CODE_0 ]]").
     *
     * @param  array<string, string>  $tokens
     */
    public function restoreCodeBlocks(string $html, array $tokens): string
    {
        if ($tokens === []) {
            return $html;
        }

        return (string) preg_replace_callback(
            '/\[\[\s*MLBS_CODE_(\d+)\s*\]\]/i',
            static fn (array $m): string => $tokens['[[MLBS_CODE_' . $m[1] . ']]'] ?? $m[0],
            $html
        );
    }

    /**
     * Split an HTML fragment into top-level-block chunks no longer than $maxChars (a single oversized
     * block is kept whole), so long guides never exceed provider output limits or HTTP timeouts.
     *
     * @return list<string>
     */
    public function splitHtmlIntoChunks(string $html, int $maxChars): array
    {
        $html = trim($html);
        if ($html === '') {
            return [];
        }
        if (mb_strlen($html) <= $maxChars) {
            return [$html];
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="mlbs-chunk-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('mlbs-chunk-root');
        if (! $root instanceof \DOMElement) {
            return [$html];
        }

        $chunks = [];
        $buffer = '';
        foreach ($root->childNodes as $node) {
            $piece = (string) $dom->saveHTML($node);
            if (trim($piece) === '') {
                continue;
            }
            if ($buffer !== '' && mb_strlen($buffer) + mb_strlen($piece) > $maxChars) {
                $chunks[] = $buffer;
                $buffer = '';
            }
            $buffer .= $piece;
        }
        if (trim($buffer) !== '') {
            $chunks[] = $buffer;
        }

        return $chunks !== [] ? $chunks : [$html];
    }

    /**
     * Translate fields with automatic retry on transient provider errors (HTTP 429/5xx, timeouts,
     * malformed JSON) and on dropped code-block placeholder tokens.
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @param  array<string, string>  $codeTokens
     * @return array<string, string>
     */
    private function translateWithRetry(array $fields, string $target, string $sourceLocale, array $cfg, array $codeTokens): array
    {
        $maxAttempts = 3;
        $lastError = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $out = $this->translateStructuredFields($fields, $target, $sourceLocale, $cfg);

                if (isset($fields['content_html']) && $codeTokens !== []) {
                    preg_match_all('/\[\[MLBS_CODE_(\d+)\]\]/', $fields['content_html'], $expected);
                    $translatedContent = (string) ($out['content_html'] ?? '');
                    foreach ($expected[1] as $idx) {
                        if (preg_match('/\[\[\s*MLBS_CODE_' . $idx . '\s*\]\]/i', $translatedContent) !== 1) {
                            throw new \RuntimeException('AI output dropped a protected code block placeholder.');
                        }
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                $lastError = $e;
                $msg = $e->getMessage();
                // Provider already retried / failed over internally: re-sending would only burn quota.
                if ($e instanceof AiProviderException && ! $e->retryable) {
                    break;
                }
                $transient = $e instanceof \Illuminate\Http\Client\ConnectionException
                    || preg_match('/HTTP (408|409|425|429|500|502|503|504)\b/', $msg) === 1
                    || str_contains($msg, 'non-JSON')
                    || str_contains($msg, 'placeholder')
                    || str_contains(strtolower($msg), 'timed out');

                if (! $transient || $attempt >= $maxAttempts) {
                    break;
                }
                if (! app()->runningUnitTests()) {
                    usleep($attempt * 1_500_000);
                }
            }
        }

        $message = $lastError ? $lastError->getMessage() : 'Unknown AI translation error.';
        if (str_contains($message, 'HTTP 503') && ! $lastError instanceof AiProviderException) {
            $message .= ' ' . __('admin_ai.err_overloaded_hint');
        }

        throw new \RuntimeException($message, 0, $lastError);
    }

    /**
     * Validate custom endpoint URL against SSRF (requires HTTPS and blocks private/reserved IPs).
     */
    public function assertSafeEndpointUrl(string $url): void
    {
        $parsed = parse_url($url);
        if (! is_array($parsed)) {
            throw new \InvalidArgumentException('Invalid custom endpoint URL.');
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (! in_array($scheme, ['https', 'http'], true) || $host === '') {
            throw new \InvalidArgumentException('Custom endpoint must be a valid HTTP/HTTPS URL.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', 'metadata.google.internal', '169.254.169.254'], true)) {
            throw new \InvalidArgumentException('Localhost and cloud metadata endpoints are blocked for security.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new \InvalidArgumentException('Private or reserved IP endpoints are not allowed.');
            }
        }
    }

    public function getDecryptedApiKey(?string $provider = null): string
    {
        $enc = '';
        if ($provider !== null && $provider !== '') {
            $profiles = $this->getStoredProfilesRaw();
            $enc = (string) ($profiles[$provider]['api_key_enc'] ?? '');
        }
        if ($enc === '') {
            $primary = (string) SiteSetting::get(self::SETTING_PROVIDER, 'gemini');
            if ($provider === null || $provider === '' || $provider === $primary) {
                $enc = (string) SiteSetting::get(self::SETTING_API_KEY, '');
            }
        }
        if ($enc === '') {
            return '';
        }

        try {
            return trim((string) Crypt::decryptString($enc));
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getStoredProfilesRaw(): array
    {
        $raw = (string) SiteSetting::get(self::SETTING_PROVIDER_PROFILES, '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, array{provider: string, label: string, model: string, endpoint: string, enabled: bool, priority: int, has_api_key: bool, masked_api_key: string, is_configured: bool, requires_key: bool, supports_endpoint: bool}>
     */
    private function getPublicProfiles(string $primaryProvider, string $primaryModel, string $primaryEndpoint, string $primaryRawKey): array
    {
        $providers = self::providers();
        $stored = $this->getStoredProfilesRaw();
        $out = [];
        $idx = 1;

        foreach ($providers as $pKey => $pMeta) {
            $row = is_array($stored[$pKey] ?? null) ? $stored[$pKey] : [];
            $model = trim((string) ($row['model'] ?? $pMeta['default_model']));
            if ($model === '') {
                $model = $pMeta['default_model'];
            }
            $endpoint = trim((string) ($row['endpoint'] ?? ''));
            $enabled = array_key_exists('enabled', $row) ? (bool) $row['enabled'] : true;
            $priority = isset($row['priority']) && is_numeric($row['priority']) ? (int) $row['priority'] : $idx;

            $rawKey = $this->getDecryptedApiKey($pKey);
            if ($pKey === $primaryProvider) {
                $model = $primaryModel;
                $endpoint = $primaryEndpoint;
                if ($rawKey === '' && $primaryRawKey !== '') {
                    $rawKey = $primaryRawKey;
                }
            }

            $requiresKey = (bool) ($pMeta['requires_key'] ?? true);
            $hasKey = $rawKey !== '';
            $isConfigured = $requiresKey ? $hasKey : ($endpoint !== '');

            $out[$pKey] = [
                'provider' => $pKey,
                'label' => $pMeta['label'],
                'model' => $model,
                'endpoint' => $endpoint,
                'enabled' => $enabled,
                'priority' => $priority,
                'has_api_key' => $hasKey,
                'masked_api_key' => $this->maskKey($rawKey),
                'is_configured' => $isConfigured,
                'requires_key' => $requiresKey,
                'supports_endpoint' => (bool) ($pMeta['supports_endpoint'] ?? false),
            ];
            $idx++;
        }

        return $out;
    }

    /**
     * Build the ordered list of configured, enabled providers (primary first, then failover backups by priority).
     *
     * @param  array<string, mixed>  $cfg
     * @return list<array<string, mixed>>
     */
    public function getFailoverChain(array $cfg): array
    {
        $providers = self::providers();
        $primary = (string) ($cfg['provider'] ?? 'gemini');
        $profiles = is_array($cfg['profiles'] ?? null) ? $cfg['profiles'] : [];
        $failoverEnabled = (bool) ($cfg['failover_enabled'] ?? true);

        $chain = [];
        $primaryProfile = is_array($profiles[$primary] ?? null) ? $profiles[$primary] : null;
        $primaryKey = $this->getDecryptedApiKey($primary);
        $primaryReqKey = (bool) ($providers[$primary]['requires_key'] ?? true);
        $primaryReady = $primaryReqKey ? ($primaryKey !== '') : (trim((string) ($cfg['endpoint'] ?? '')) !== '');

        if ($primaryReady) {
            $chain[] = array_merge($cfg, [
                'provider' => $primary,
                'provider_label' => $providers[$primary]['label'] ?? $primary,
                'api_key' => $primaryKey,
            ]);
        }

        if (! $failoverEnabled) {
            return $chain;
        }

        $backups = [];
        foreach ($profiles as $pKey => $prof) {
            if ($pKey === $primary || ! isset($providers[$pKey])) {
                continue;
            }
            if (empty($prof['enabled']) || empty($prof['is_configured'])) {
                continue;
            }
            $backups[] = $prof;
        }

        usort($backups, static fn (array $a, array $b): int => ((int) ($a['priority'] ?? 99)) <=> ((int) ($b['priority'] ?? 99)));

        foreach ($backups as $prof) {
            $pKey = (string) $prof['provider'];
            $chain[] = array_merge($cfg, [
                'provider' => $pKey,
                'provider_label' => (string) $prof['label'],
                'model' => (string) $prof['model'],
                'endpoint' => (string) ($prof['endpoint'] ?? ''),
                'api_key' => $this->getDecryptedApiKey($pKey),
            ]);
        }

        return $chain;
    }

    public function maskKey(string $key): string
    {
        $len = strlen($key);
        if ($len === 0) {
            return '';
        }
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($key, 0, 4) . str_repeat('*', min(16, $len - 8)) . substr($key, -4);
    }

    /**
     * Dispatch translation request across the ordered provider failover chain.
     * If Provider A runs out of quota/tokens or errors, automatically switches to Provider B, C, etc.
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function translateStructuredFields(array $fields, string $targetLocale, string $sourceLocale, array $cfg): array
    {
        $chain = $this->getFailoverChain($cfg);
        if ($chain === []) {
            throw new AiProviderException((string) __('admin_ai.err_not_configured'), 401, false);
        }

        $failures = [];
        $lastStatus = 0;

        foreach ($chain as $candidate) {
            $provider = (string) $candidate['provider'];
            $apiKey = (string) ($candidate['api_key'] ?? '');

            try {
                $this->lastUsedModel = null;
                $out = match ($provider) {
                    'gemini' => $this->callGeminiInteractions($fields, $targetLocale, $sourceLocale, $apiKey, $candidate),
                    'deepl' => $this->callDeepL($fields, $targetLocale, $sourceLocale, $apiKey),
                    'libretranslate' => $this->callLibreTranslate($fields, $targetLocale, $sourceLocale, $apiKey, $candidate),
                    default => $this->callOpenAiCompatible($fields, $targetLocale, $sourceLocale, $apiKey, $candidate),
                };

                $this->lastUsedProvider = $provider;
                $this->lastUsedProviderLabel = (string) ($candidate['provider_label'] ?? $provider);
                if ($this->lastUsedModel === null) {
                    $this->lastUsedModel = (string) ($candidate['model'] ?? '');
                }

                if ($failures !== []) {
                    \Illuminate\Support\Facades\Log::info('AI Translator failed over to backup provider', [
                        'succeeded_provider' => $provider,
                        'succeeded_model' => $this->lastUsedModel,
                        'prior_failures' => $failures,
                    ]);
                }

                return $out;
            } catch (\Throwable $e) {
                $lastStatus = $e instanceof AiProviderException ? $e->httpStatus : 0;
                $failures[] = ($candidate['provider_label'] ?? $provider) . ': ' . Str::limit($e->getMessage(), 180);
            }
        }

        if (count($failures) === 1) {
            throw new AiProviderException($failures[0], $lastStatus, false);
        }

        throw new AiProviderException(
            __('admin_ai.err_all_providers_failed', ['details' => implode(' | ', $failures)]),
            $lastStatus,
            false
        );
    }

    /**
     * Google AI Studio Interactions API v1 (same official endpoint & headers as MultiBasa WP plugin).
     *
     * Free-tier aware: honours Google's `retryDelay` on 429, retries 5xx with backoff, and automatically
     * fails over to free-tier models when the selected model is paid-only, overloaded or rate-limited
     * (Gemini quotas are per model, so another free model usually still has capacity).
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function callGeminiInteractions(array $fields, string $targetLocale, string $sourceLocale, string $apiKey, array $cfg): array
    {
        $prompt = $this->buildJsonTranslationPrompt($fields, $targetLocale, $sourceLocale, $cfg);
        $failures = [];

        foreach ($this->geminiModelChain((string) $cfg['model']) as $model) {
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    $resp = $this->sendGeminiRequest($model, $prompt, array_keys($fields), $apiKey);
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    $failures[] = $model . ': ' . Str::limit($e->getMessage(), 120);
                    if ($attempt < 2) {
                        $this->pause(2);
                        continue;
                    }
                    break;
                }

                if ($resp->successful()) {
                    $json = $resp->json();
                    $rawText = $this->extractGeminiText(is_array($json) ? $json : []);
                    $decoded = $this->decodeTranslatedJson($rawText, array_keys($fields));
                    $this->lastUsedModel = $model;

                    return $decoded;
                }

                $status = $resp->status();
                $googleMsg = (string) ($resp->json('error.message') ?? Str::limit($resp->body(), 300));
                $kind = $this->classifyGeminiError($status, $googleMsg, (string) $resp->body());

                // Project/key-level problems: switching models will never help.
                if ($kind === 'fatal') {
                    throw new AiProviderException($this->friendlyGeminiError($status, $googleMsg, $model), $status, false);
                }

                $retryAfter = $this->parseRetryDelaySeconds($resp);
                if ($kind === 'transient' && $attempt < 2 && ($retryAfter === null || $retryAfter <= self::MAX_INLINE_WAIT_SECONDS)) {
                    $this->pause($retryAfter ?? 3);
                    continue;
                }

                $failures[] = $model . ' (HTTP ' . $status . '): ' . Str::limit($googleMsg, 160);
                $this->lastGeminiFailure = ['status' => $status, 'message' => $googleMsg, 'model' => $model, 'retry_after' => $retryAfter];
                break; // try next model in the free-tier chain
            }
        }

        $last = $this->lastGeminiFailure;
        $friendly = $last
            ? $this->friendlyGeminiError((int) $last['status'], (string) $last['message'], (string) $last['model'], $last['retry_after'])
            : 'Gemini API request failed.';

        throw new AiProviderException(
            $friendly . ' [' . implode(' | ', array_slice($failures, 0, 4)) . ']',
            (int) ($last['status'] ?? 0),
            false
        );
    }

    /**
     * @param  list<string>  $keys
     */
    private function sendGeminiRequest(string $model, string $prompt, array $keys, string $apiKey): \Illuminate\Http\Client\Response
    {
        $properties = [];
        foreach ($keys as $k) {
            $properties[$k] = ['type' => 'string'];
        }

        $body = [
            'model' => $model,
            'input' => $prompt,
            'store' => false,
            'response_format' => [
                'type' => 'text',
                'mime_type' => 'application/json',
                'schema' => [
                    'type' => 'object',
                    'properties' => $properties,
                    'required' => array_values($keys),
                ],
            ],
        ];

        // Gemini 4 defaults to `high` thinking; `low` keeps translation fast & cheap on quota.
        if (str_starts_with(strtolower($model), 'gemini-4-')) {
            $body['generation_config'] = ['thinking_level' => 'low'];
        }

        return Http::timeout(90)
            ->connectTimeout(15)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Api-Revision' => '2026-05-20',
                'Accept' => 'application/json',
            ])
            ->post('https://generativelanguage.googleapis.com/v1/interactions', $body);
    }

    /**
     * Selected model first, then free-tier fallbacks (deduplicated).
     *
     * @return list<string>
     */
    public function geminiModelChain(string $selected): array
    {
        $selected = trim($selected) !== '' ? trim($selected) : 'gemini-4-hydrogen';

        return array_values(array_unique(array_merge([$selected], self::GEMINI_FREE_FALLBACK_CHAIN)));
    }

    /**
     * 'fatal'     = key/project problem (invalid key, verification, billing) -> stop immediately.
     * 'transient' = overload / rate limit / timeout -> wait & retry, then fail over.
     * 'model'     = this model can't be used by this key (paid-only, not found, unsupported) -> fail over.
     */
    private function classifyGeminiError(int $status, string $message, string $rawBody): string
    {
        $m = strtolower($message . ' ' . $rawBody);

        if ($status === 401 || str_contains($m, 'api key not valid') || str_contains($m, 'api_key_invalid')
            || str_contains($m, 'free_tier_verification_required') || str_contains($m, 'leaked')
            || str_contains($m, 'project has been denied') || str_contains($m, 'outstanding balance')
            || str_contains($m, 'billing account') && $status === 403) {
            return 'fatal';
        }

        // A free key calling a paid-only model typically returns 429 with "limit: 0" or 403/400 "not available".
        if (str_contains($m, 'limit: 0') || str_contains($m, 'free tier') || str_contains($m, 'not available')
            || str_contains($m, 'not found') || str_contains($m, 'not supported') || str_contains($m, 'is not supported')
            || in_array($status, [400, 403, 404], true)) {
            return 'model';
        }

        if (in_array($status, [408, 409, 425, 429, 500, 502, 503, 504], true)) {
            return 'transient';
        }

        return 'model';
    }

    private function friendlyGeminiError(int $status, string $googleMsg, string $model, ?int $retryAfter = null): string
    {
        $m = strtolower($googleMsg);

        $key = match (true) {
            $status === 401 || str_contains($m, 'api key not valid') || str_contains($m, 'api_key_invalid') => 'admin_ai.err_gemini_invalid_key',
            str_contains($m, 'free_tier_verification_required') || str_contains($m, 'verification') => 'admin_ai.err_gemini_verification',
            str_contains($m, 'leaked') => 'admin_ai.err_gemini_leaked',
            str_contains($m, 'limit: 0') || in_array($model, self::GEMINI_PAID_ONLY_MODELS, true) => 'admin_ai.err_gemini_paid_model',
            $status === 429 => 'admin_ai.err_gemini_rate_limited',
            $status === 404 || str_contains($m, 'not found') => 'admin_ai.err_gemini_model_not_found',
            $status >= 500 => 'admin_ai.err_gemini_overloaded',
            default => null,
        };

        $prefix = 'Gemini API HTTP ' . $status;
        if ($key === null) {
            return $prefix . ': ' . Str::limit($googleMsg, 220);
        }

        return $prefix . ': ' . __($key, ['model' => $model, 'seconds' => (string) max(1, (int) ($retryAfter ?? 60))]);
    }

    /**
     * Parse Google's `RetryInfo.retryDelay` (e.g. "37s" / "1.5s") or the Retry-After header.
     */
    private function parseRetryDelaySeconds(\Illuminate\Http\Client\Response $resp): ?int
    {
        $header = trim((string) $resp->header('Retry-After'));
        if ($header !== '' && ctype_digit($header)) {
            return max(1, (int) $header);
        }

        $details = $resp->json('error.details');
        if (is_array($details)) {
            foreach ($details as $d) {
                if (is_array($d) && isset($d['retryDelay']) && preg_match('/^([\d.]+)s$/', (string) $d['retryDelay'], $mm) === 1) {
                    return max(1, (int) ceil((float) $mm[1]));
                }
            }
        }

        if (preg_match('/retry in ([\d.]+)\s*s/i', (string) $resp->json('error.message'), $mm) === 1) {
            return max(1, (int) ceil((float) $mm[1]));
        }

        return null;
    }

    private function pause(float $seconds): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        usleep((int) round(min($seconds, self::MAX_INLINE_WAIT_SECONDS) * 1_000_000));
    }

    /**
     * OpenAI / OpenRouter / Groq (OpenAI-compatible Chat Completions API).
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function callOpenAiCompatible(array $fields, string $targetLocale, string $sourceLocale, string $apiKey, array $cfg): array
    {
        $provider = (string) $cfg['provider'];
        $defaultEndpoints = [
            'openai' => 'https://api.openai.com/v1/chat/completions',
            'openrouter' => 'https://openrouter.ai/api/v1/chat/completions',
            'groq' => 'https://api.groq.com/openai/v1/chat/completions',
        ];

        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));
        if ($endpoint === '') {
            $endpoint = $defaultEndpoints[$provider] ?? $defaultEndpoints['openai'];
        } else {
            $this->assertSafeEndpointUrl($endpoint);
        }

        $prompt = $this->buildJsonTranslationPrompt($fields, $targetLocale, $sourceLocale, $cfg);

        $headers = [
            'Authorization' => 'Bearer ' . $apiKey,
            'Accept' => 'application/json',
        ];
        if ($provider === 'openrouter') {
            $headers['HTTP-Referer'] = (string) config('app.url', 'https://multibasa.com');
            $headers['X-Title'] = 'MultiBasa CMS';
        }

        $resp = Http::timeout(90)->connectTimeout(15)
            ->withHeaders($headers)
            ->post($endpoint, [
                'model' => (string) $cfg['model'],
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are an expert technical SaaS documentation translator. Return strictly valid JSON with the exact same keys as the input JSON.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

        if (! $resp->successful()) {
            $errMsg = (string) ($resp->json('error.message') ?? $resp->body());
            throw new \RuntimeException(strtoupper($provider) . ' API HTTP ' . $resp->status() . ': ' . Str::limit($errMsg, 220));
        }

        $rawText = (string) ($resp->json('choices.0.message.content') ?? '');

        return $this->decodeTranslatedJson($rawText, array_keys($fields));
    }

    /**
     * DeepL API v2 (auto-detects Free :fx vs Pro endpoint, preserves HTML markup).
     *
     * @param  array<string, string>  $fields
     * @return array<string, string>
     */
    private function callDeepL(array $fields, string $targetLocale, string $sourceLocale, string $apiKey): array
    {
        $isFree = str_ends_with(trim($apiKey), ':fx');
        $endpoint = $isFree
            ? 'https://api-free.deepl.com/v2/translate'
            : 'https://api.deepl.com/v2/translate';

        $deeplMap = [
            'en' => 'EN-US',
            'id' => 'ID',
            'ja' => 'JA',
            'ar' => 'AR',
            'es' => 'ES',
            'zh' => 'ZH-HANS',
            'de' => 'DE',
            'fr' => 'FR',
            'pt' => 'PT-BR',
            'ko' => 'KO',
            'ru' => 'RU',
            'it' => 'IT',
            'tr' => 'TR',
            'th' => 'TH',
        ];
        $targetCode = $deeplMap[$targetLocale] ?? strtoupper($targetLocale);
        $sourceCode = strtoupper(explode('-', $sourceLocale, 2)[0]);

        $keys = array_keys($fields);
        $texts = array_values($fields);

        $resp = Http::timeout(90)->connectTimeout(15)
            ->withHeaders([
                'Authorization' => 'DeepL-Auth-Key ' . $apiKey,
                'Accept' => 'application/json',
            ])
            ->post($endpoint, [
                'text' => $texts,
                'source_lang' => $sourceCode,
                'target_lang' => $targetCode,
                'tag_handling' => 'html',
            ]);

        if (! $resp->successful()) {
            $errMsg = (string) ($resp->json('message') ?? $resp->body());
            throw new \RuntimeException('DeepL API HTTP ' . $resp->status() . ': ' . Str::limit($errMsg, 220));
        }

        $items = $resp->json('translations');
        if (! is_array($items)) {
            throw new \RuntimeException('Unexpected DeepL response structure.');
        }

        $out = [];
        foreach ($keys as $idx => $key) {
            $out[$key] = (string) ($items[$idx]['text'] ?? $fields[$key]);
        }

        return $out;
    }

    /**
     * Self-hosted LibreTranslate API.
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function callLibreTranslate(array $fields, string $targetLocale, string $sourceLocale, string $apiKey, array $cfg): array
    {
        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));
        if ($endpoint === '') {
            throw new \RuntimeException('LibreTranslate endpoint URL is required.');
        }
        $this->assertSafeEndpointUrl($endpoint);

        $out = [];
        foreach ($fields as $key => $value) {
            $payload = [
                'q' => $value,
                'source' => $sourceLocale,
                'target' => $targetLocale,
                'format' => $key === 'content_html' ? 'html' : 'text',
            ];
            if ($apiKey !== '') {
                $payload['api_key'] = $apiKey;
            }

            $resp = Http::timeout(45)->post($endpoint, $payload);
            if (! $resp->successful()) {
                throw new \RuntimeException('LibreTranslate HTTP ' . $resp->status() . ': ' . Str::limit($resp->body(), 200));
            }
            $out[$key] = (string) ($resp->json('translatedText') ?? $value);
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     */
    private function buildJsonTranslationPrompt(array $fields, string $targetLocale, string $sourceLocale, array $cfg): string
    {
        $localeMgr = locale_manager();
        $sourceMeta = $localeMgr->meta($sourceLocale);
        $targetMeta = $localeMgr->meta($targetLocale);
        $sourceName = (string) ($sourceMeta['name'] ?? strtoupper($sourceLocale));
        $targetName = (string) ($targetMeta['name'] ?? strtoupper($targetLocale));
        $targetNative = (string) ($targetMeta['native_name'] ?? $targetName);
        $tone = (string) ($cfg['tone'] ?? 'professional');

        $glossaryLines = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) ($cfg['glossary'] ?? '')) ?: [])));
        $glossaryNote = $glossaryLines !== []
            ? 'Preserve these brand/technical terms verbatim without translating them: ' . implode(', ', array_slice($glossaryLines, 0, 40)) . '.'
            : '';

        $slugRule = isset($fields['slug_hint'])
            ? "- For key \"slug_hint\": ALWAYS translate the URL slug into natural lowercase {$targetName} ({$targetLocale}) words joined by hyphens \"-\" (NEVER keep the English or Indonesian source slug!). Use native {$targetName} script characters for non-Latin languages such as Japanese, Arabic, Chinese, Korean, Hindi, Russian, and Thai (for example クイックスタート-インストール), and lowercase ASCII a-z0-9 hyphens for Latin languages."
            : '';
        $seoLengthRule = (isset($fields['meta_title']) || isset($fields['meta_description']))
            ? "\n- Keep \"meta_title\" concise (<= 65 characters) and \"meta_description\" clear and compelling (90-160 characters) for Google SERP display."
            : '';

        $inputJson = (string) json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return <<<PROMPT
Translate the following JSON object from {$sourceName} ({$sourceLocale}) into natural, idiomatic {$targetName} ({$targetNative}, locale code: {$targetLocale}).

Style / Tone: {$tone}.
{$glossaryNote}

Strict Rules:
- Return ONLY a valid JSON object containing the EXACT same keys as the input.
- For "content_html": preserve ALL HTML tags, attributes, heading IDs, links, and classes accurately; translate ONLY visible human text.
- Preserve every placeholder token like [[MLBS_CODE_0]], [[MLBS_CODE_1]] verbatim without altering or removing them.
- Avoid em-dashes (—); use commas, colons, or standard hyphens when needed.
{$slugRule}{$seoLengthRule}

Input JSON:
{$inputJson}
PROMPT;
    }

    /**
     * Extract text output from Google AI Studio Interactions API v1 payload.
     *
     * @param  array<string, mixed>  $json
     */
    private function extractGeminiText(array $json): string
    {
        // Primary Interactions API v1 schema (`Api-Revision: 2026-05-20`): trailing `model_output` steps.
        if (isset($json['steps']) && is_array($json['steps'])) {
            $chunks = [];
            for ($i = count($json['steps']) - 1; $i >= 0; $i--) {
                $step = $json['steps'][$i];
                if (! is_array($step)) {
                    continue;
                }
                if (($step['type'] ?? '') === 'model_output') {
                    $stepText = '';
                    foreach ((array) ($step['content'] ?? []) as $part) {
                        if (is_array($part) && ($part['type'] ?? '') === 'text' && is_string($part['text'] ?? null)) {
                            $stepText .= $part['text'];
                        }
                    }
                    if ($stepText !== '') {
                        array_unshift($chunks, $stepText);
                    }
                } elseif ($chunks !== []) {
                    break;
                }
            }
            $joined = trim(implode('', $chunks));
            if ($joined !== '') {
                return $joined;
            }
        }

        // Secondary fallback: pre-revision `outputs[]` schema.
        if (isset($json['outputs']) && is_array($json['outputs'])) {
            foreach (array_reverse($json['outputs']) as $output) {
                if (! is_array($output)) {
                    continue;
                }
                if (($output['type'] ?? '') === 'text' && is_string($output['text'] ?? null) && trim($output['text']) !== '') {
                    return trim($output['text']);
                }
                if (isset($output['content']) && is_array($output['content'])) {
                    foreach ($output['content'] as $part) {
                        if (is_array($part) && is_string($part['text'] ?? null) && trim($part['text']) !== '') {
                            return trim($part['text']);
                        }
                    }
                }
            }
        }

        // Fallback compatibility if proxied via generateContent structure
        $cand = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;

        return is_string($cand) ? trim($cand) : '';
    }

    /**
     * @param  list<string>  $expectedKeys
     * @return array<string, string>
     */
    private function decodeTranslatedJson(string $rawText, array $expectedKeys): array
    {
        $clean = trim($rawText);
        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $clean, $m) === 1) {
            $clean = trim((string) $m[1]);
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($clean, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            throw new \RuntimeException('AI provider returned non-JSON output.');
        }

        $out = [];
        foreach ($expectedKeys as $k) {
            $val = $decoded[$k] ?? '';
            $out[$k] = is_scalar($val) ? (string) $val : '';
        }

        return $out;
    }
}
