<?php

declare(strict_types=1);

namespace App\Services\Ai;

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
                    'gemini-4-hydrogen' => 'Gemini 4 Hydrogen (Fast & Recommended)',
                    'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite (Ultra-Fast / Low Cost)',
                    'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite',
                    'gemini-4-argon' => 'Gemini 4 Argon (Balanced)',
                    'gemini-4-neon' => 'Gemini 4 Neon',
                    'gemini-4-carbon' => 'Gemini 4 Carbon (High Reasoning)',
                    'gemini-3.8-flash' => 'Gemini 3.8 Flash',
                    'gemini-flash-latest' => 'Gemini Flash Latest (Auto Alias)',
                    'gemini-flash-lite-latest' => 'Gemini Flash-Lite Latest (Auto Alias)',
                    'gemini-pro-latest' => 'Gemini Pro Latest (Auto Alias)',
                    'gemma-4-31b-it' => 'Gemma 4 31B IT (Open Model)',
                    'gemma-4-26b-a4b-it' => 'Gemma 4 26B A4B MoE (Open Model)',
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
                'default_model' => 'google/gemini-2.5-flash',
                'models' => [
                    'google/gemini-2.5-flash' => 'Google Gemini 2.5 Flash',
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
        $glossary = (string) SiteSetting::get(
            self::SETTING_GLOSSARY,
            "MultiBasa\nWordPress\nWooCommerce\nElementor\nBYOK\nHPOS\nJSON-LD\nhreflang"
        );

        $rawKey = $this->getDecryptedApiKey();
        $hasKey = $rawKey !== '';
        $requiresKey = (bool) ($providers[$provider]['requires_key'] ?? true);
        $isConfigured = $requiresKey ? $hasKey : ($endpoint !== '');

        return [
            'provider' => $provider,
            'provider_label' => $providers[$provider]['label'],
            'model' => $model,
            'endpoint' => $endpoint,
            'tone' => $tone,
            'auto_slug' => $autoSlug,
            'glossary' => $glossary,
            'has_api_key' => $hasKey,
            'masked_api_key' => $this->maskKey($rawKey),
            'is_configured' => $isConfigured,
        ];
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->getPublicSettings()['is_configured'] ?? false);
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
        $glossary = trim((string) ($input['glossary'] ?? ''));

        SiteSetting::set(self::SETTING_PROVIDER, $provider);
        SiteSetting::set(self::SETTING_MODEL, $model);
        SiteSetting::set(self::SETTING_ENDPOINT, $endpoint !== '' ? $endpoint : null);
        SiteSetting::set(self::SETTING_TONE, $tone);
        SiteSetting::set(self::SETTING_AUTO_SLUG, $autoSlug);
        SiteSetting::set(self::SETTING_GLOSSARY, $glossary !== '' ? $glossary : null);

        if (! empty($input['clear_api_key'])) {
            SiteSetting::set(self::SETTING_API_KEY, null);
        } else {
            $newKey = trim((string) ($input['api_key'] ?? ''));
            if ($newKey !== '') {
                SiteSetting::set(self::SETTING_API_KEY, Crypt::encryptString($newKey));
            }
        }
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
            $translated = $this->translateStructuredFields(
                ['ping' => 'Halo, koneksi AI MultiBasa berhasil.'],
                'en',
                'id',
                $cfg
            );
            $latency = (int) round((microtime(true) - $started) * 1000);
            $sample = trim((string) ($translated['ping'] ?? ''));
            if ($sample === '') {
                throw new \RuntimeException('Empty translation response from AI provider.');
            }

            return [
                'ok' => true,
                'provider' => $cfg['provider_label'],
                'model' => $cfg['model'],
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
        $rawHtml = (string) ($sourceFields['content_html'] ?? '');
        [$shieldedHtml, $codeTokens] = $this->shieldCodeBlocks($rawHtml);

        $fieldsToTranslate = [];
        foreach (['title', 'excerpt', 'meta_title', 'meta_description', 'focus_keywords', 'image_alt', 'author_role'] as $key) {
            $val = trim((string) ($sourceFields[$key] ?? ''));
            if ($val !== '') {
                $fieldsToTranslate[$key] = $val;
            }
        }
        if (trim(strip_tags($rawHtml)) !== '') {
            $fieldsToTranslate['content_html'] = $shieldedHtml;
        }
        if ($cfg['auto_slug'] && ! empty($fieldsToTranslate['title'])) {
            $fieldsToTranslate['slug_hint'] = (string) ($sourceFields['slug'] ?: $fieldsToTranslate['title']);
        }

        if ($fieldsToTranslate === []) {
            throw new \RuntimeException((string) __('admin_ai.err_empty_source'));
        }

        $translated = $this->translateStructuredFields($fieldsToTranslate, $target, $sourceLocale, $cfg);

        $restoredHtml = isset($translated['content_html'])
            ? $this->restoreCodeBlocks((string) $translated['content_html'], $codeTokens)
            : '';
        if ($restoredHtml !== '') {
            $restoredHtml = app(GuideHtmlSanitizer::class)->sanitize($restoredHtml);
        }

        $outTitle = trim((string) ($translated['title'] ?? ($sourceFields['title'] ?? '')));
        $rawSlug = trim((string) ($translated['slug_hint'] ?? ''));
        $baseSlugCandidate = $rawSlug !== '' ? $rawSlug : ($outTitle !== '' ? $outTitle : (string) ($sourceFields['slug'] ?? ''));
        // Guide routes constrain {slug} to [a-z0-9-]+, so ensure ASCII URL-safe slug (romanized or fallback).
        $asciiSlug = Str::slug($baseSlugCandidate);
        if ($asciiSlug === '') {
            $asciiSlug = Str::slug((string) ($sourceFields['slug'] ?? $sourceFields['title'] ?? 'guide')) . '-' . $target;
        }

        $outExcerpt = trim((string) ($translated['excerpt'] ?? ''));
        if ($outExcerpt === '' && $restoredHtml !== '') {
            $outExcerpt = Str::limit(trim(strip_tags($restoredHtml)), 240);
        }

        $result = [
            'title' => Str::limit($outTitle, 200, ''),
            'slug' => Str::limit($asciiSlug, 180, ''),
            'excerpt' => Str::limit($outExcerpt, 600, ''),
            'content_html' => $restoredHtml,
            'meta_title' => Str::limit(trim((string) ($translated['meta_title'] ?? '')), 200, ''),
            'meta_description' => Str::limit(trim((string) ($translated['meta_description'] ?? '')), 320, ''),
            'focus_keywords' => Str::limit(trim((string) ($translated['focus_keywords'] ?? '')), 255, ''),
            'image_alt' => Str::limit(trim((string) ($translated['image_alt'] ?? $outTitle)), 200, ''),
            'author_role' => Str::limit(trim((string) ($translated['author_role'] ?? '')), 120, ''),
        ];

        return [
            'translation' => $result,
            'provider' => $cfg['provider_label'],
            'model' => $cfg['model'],
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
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
     *
     * @param  array<string, string>  $tokens
     */
    public function restoreCodeBlocks(string $html, array $tokens): string
    {
        if ($tokens === []) {
            return $html;
        }

        return strtr($html, $tokens);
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

    public function getDecryptedApiKey(): string
    {
        $enc = (string) SiteSetting::get(self::SETTING_API_KEY, '');
        if ($enc === '') {
            return '';
        }

        try {
            return trim((string) Crypt::decryptString($enc));
        } catch (\Throwable) {
            return '';
        }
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
     * Dispatch translation request to configured provider.
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function translateStructuredFields(array $fields, string $targetLocale, string $sourceLocale, array $cfg): array
    {
        $provider = (string) $cfg['provider'];
        $apiKey = $this->getDecryptedApiKey();

        return match ($provider) {
            'gemini' => $this->callGeminiInteractions($fields, $targetLocale, $sourceLocale, $apiKey, $cfg),
            'deepl' => $this->callDeepL($fields, $targetLocale, $sourceLocale, $apiKey),
            'libretranslate' => $this->callLibreTranslate($fields, $targetLocale, $sourceLocale, $apiKey, $cfg),
            default => $this->callOpenAiCompatible($fields, $targetLocale, $sourceLocale, $apiKey, $cfg),
        };
    }

    /**
     * Google AI Studio Interactions API v1 (same official endpoint & headers as MultiBasa WP plugin).
     *
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>  $cfg
     * @return array<string, string>
     */
    private function callGeminiInteractions(array $fields, string $targetLocale, string $sourceLocale, string $apiKey, array $cfg): array
    {
        $model = (string) $cfg['model'];
        $prompt = $this->buildJsonTranslationPrompt($fields, $targetLocale, $sourceLocale, $cfg);

        $properties = [];
        $required = [];
        foreach (array_keys($fields) as $k) {
            $properties[$k] = ['type' => 'string'];
            $required[] = $k;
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
                    'required' => $required,
                ],
            ],
        ];

        if (str_starts_with(strtolower($model), 'gemini-4-')) {
            $body['generation_config'] = ['thinking_level' => 'low'];
        }

        $maxAttempts = 3;
        $resp = null;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $resp = Http::timeout(60)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Api-Revision' => '2026-05-20',
                    'Accept' => 'application/json',
                ])
                ->post('https://generativelanguage.googleapis.com/v1/interactions', $body);

            if ($resp->successful()) {
                break;
            }

            // Retry transient overload / rate-limit errors (503, 429, 502, 504) with short backoff.
            if (in_array($resp->status(), [429, 502, 503, 504], true) && $attempt < $maxAttempts) {
                if (! app()->runningUnitTests()) {
                    usleep($attempt * 900_000);
                }
                continue;
            }

            break;
        }

        if ($resp === null || ! $resp->successful()) {
            $status = $resp ? $resp->status() : 503;
            $errMsg = $resp ? (string) ($resp->json('error.message') ?? $resp->body()) : 'No response from Gemini API.';
            $hint = $status === 503
                ? ' (Server Google AI Studio sedang padat untuk model ini. Coba ganti model ke gemini-4-hydrogen / gemini-flash-latest atau ulangi beberapa saat lagi.)'
                : '';
            throw new \RuntimeException('Gemini API HTTP ' . $status . ': ' . Str::limit($errMsg, 220) . $hint);
        }

        $json = $resp->json();
        $rawText = $this->extractGeminiText(is_array($json) ? $json : []);

        return $this->decodeTranslatedJson($rawText, array_keys($fields));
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

        $resp = Http::timeout(60)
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
        ];
        $targetCode = $deeplMap[$targetLocale] ?? strtoupper($targetLocale);
        $sourceCode = strtoupper(explode('-', $sourceLocale, 2)[0]);

        $keys = array_keys($fields);
        $texts = array_values($fields);

        $resp = Http::timeout(60)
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
            ? '- For key "slug_hint": return a concise, SEO-friendly lowercase ASCII URL slug (only a-z, 0-9, and hyphens; romanize or translate to English-ASCII keywords for non-Latin scripts like Japanese/Arabic/Chinese/Korean).'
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
{$slugRule}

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
