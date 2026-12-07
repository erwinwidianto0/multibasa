<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\TranslateMissingGuideLocalesJob;
use App\Services\Ai\AiTranslatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiTranslatorController extends Controller
{
    public function __construct(
        private readonly AiTranslatorService $ai,
    ) {}

    public function index(): View
    {
        return view('admin.settings.ai-translator', [
            'aiSettings' => $this->ai->getPublicSettings(),
            'missingStats' => $this->ai->getMissingTranslationsStats(),
            'providers' => AiTranslatorService::providers(),
            'tones' => AiTranslatorService::tones(),
            'targetLocales' => locale_manager()->allMeta(locale_manager()->translationTargetLocales()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $providerKeys = array_keys(AiTranslatorService::providers());
        $toneKeys = array_keys(AiTranslatorService::tones());

        $data = $request->validate([
            'provider' => ['required', 'string', Rule::in($providerKeys)],
            'model' => ['nullable', 'string', 'max:160'],
            'custom_model' => ['nullable', 'string', 'max:160'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'clear_api_key' => ['nullable', 'boolean'],
            'endpoint' => ['nullable', 'url', 'max:500'],
            'tone' => ['required', 'string', Rule::in($toneKeys)],
            'auto_slug' => ['nullable', 'boolean'],
            'auto_bg_enabled' => ['nullable', 'boolean'],
            'failover_enabled' => ['nullable', 'boolean'],
            'glossary' => ['nullable', 'string', 'max:4000'],
            'profiles' => ['nullable', 'array'],
            'profiles.*.enabled' => ['nullable', 'boolean'],
            'profiles.*.priority' => ['nullable', 'integer', 'min:1', 'max:99'],
            'profiles.*.model' => ['nullable', 'string', 'max:160'],
            'profiles.*.api_key' => ['nullable', 'string', 'max:500'],
            'profiles.*.clear_api_key' => ['nullable', 'boolean'],
            'profiles.*.endpoint' => ['nullable', 'url', 'max:500'],
        ]);

        try {
            $this->ai->saveSettings([
                'provider' => $data['provider'],
                'model' => $data['model'] ?? '',
                'custom_model' => $data['custom_model'] ?? '',
                'api_key' => $data['api_key'] ?? '',
                'clear_api_key' => $request->boolean('clear_api_key'),
                'endpoint' => $data['endpoint'] ?? '',
                'tone' => $data['tone'],
                'auto_slug' => $request->boolean('auto_slug'),
                'auto_bg_enabled' => $request->boolean('auto_bg_enabled'),
                'failover_enabled' => $request->boolean('failover_enabled'),
                'glossary' => $data['glossary'] ?? '',
                'profiles' => is_array($request->input('profiles')) ? $request->input('profiles') : [],
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()
                ->withInput($request->except('api_key'))
                ->withErrors(['endpoint' => $e->getMessage()]);
        }

        return redirect()
            ->to(lroute('admin.ai-translator'))
            ->with('status', __('admin_ai.flash_saved'));
    }

    public function testConnection(Request $request): JsonResponse|RedirectResponse
    {
        @set_time_limit(180);
        $result = $this->ai->testConnection();

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        if (! $result['ok']) {
            return back()->withErrors([
                'ai_test' => __('admin_ai.flash_test_failed', ['error' => $result['error'] ?? 'Unknown error']),
            ]);
        }

        if (! empty($result['fallback_used'])) {
            return back()->with('status', __('admin_ai.flash_test_ok_fallback', [
                'configured' => ($result['configured_provider'] ?? '') . ' (' . ($result['configured_model'] ?? '') . ')',
                'model' => $result['provider'] . ' · ' . $result['model'],
                'ms' => $result['latency_ms'],
            ]));
        }

        return back()->with('status', __('admin_ai.flash_test_ok', [
            'provider' => $result['provider'],
            'model' => $result['model'],
            'ms' => $result['latency_ms'],
            'sample' => $result['sample'],
        ]));
    }

    public function runMissing(Request $request): JsonResponse|RedirectResponse
    {
        if (! $this->ai->isConfigured()) {
            $msg = __('admin_ai.err_not_configured');
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['ai_bg' => $msg]);
        }

        $stats = $this->ai->getMissingTranslationsStats();
        if (($stats['missing_pairs'] ?? 0) === 0) {
            $msg = __('admin_ai.bg_nothing_missing');
            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'message' => $msg, 'queued' => 0]);
            }

            return back()->with('status', $msg);
        }

        if (config('queue.default') === 'sync' && ! app()->runningUnitTests()) {
            TranslateMissingGuideLocalesJob::dispatchAfterResponse(null, 18, true);
        } else {
            TranslateMissingGuideLocalesJob::dispatch(null, 18, true);
        }

        $msg = __('admin_ai.bg_queued', ['count' => $stats['missing_pairs']]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg, 'queued' => $stats['missing_pairs']]);
        }

        return back()->with('status', $msg);
    }
}
