<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
            'providers' => AiTranslatorService::providers(),
            'tones' => AiTranslatorService::tones(),
            'targetLocales' => locale_manager()->allMeta(locale_manager()->prefixedLocales()),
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
            'glossary' => ['nullable', 'string', 'max:4000'],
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
                'glossary' => $data['glossary'] ?? '',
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
        $result = $this->ai->testConnection();

        if ($request->expectsJson()) {
            return response()->json($result, $result['ok'] ? 200 : 422);
        }

        if (! $result['ok']) {
            return back()->withErrors([
                'ai_test' => __('admin_ai.flash_test_failed', ['error' => $result['error'] ?? 'Unknown error']),
            ]);
        }

        return back()->with('status', __('admin_ai.flash_test_ok', [
            'provider' => $result['provider'],
            'model' => $result['model'],
            'ms' => $result['latency_ms'],
            'sample' => $result['sample'],
        ]));
    }
}
