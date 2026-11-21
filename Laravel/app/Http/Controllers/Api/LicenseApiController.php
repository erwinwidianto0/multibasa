<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Licensing\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseApiController extends Controller
{
    public function __construct(
        private readonly LicenseService $licenses,
    ) {}

    public function activate(Request $request): JsonResponse
    {
        if ($request->query->has('license_key')) {
            return response()->json([
                'ok' => false,
                'code' => 'query_key_forbidden',
                'message' => 'Kirim license_key hanya melalui JSON body POST (bukan URL query string).',
            ], 400);
        }

        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'domain' => ['required', 'string', 'max:255'],
            'plugin_slug' => ['nullable', 'string', 'max:64'],
            'plugin_version' => ['nullable', 'string', 'max:32'],
            'wp_version' => ['nullable', 'string', 'max:32'],
            'php_version' => ['nullable', 'string', 'max:32'],
        ]);

        $res = $this->licenses->activate(
            (string) $validated['license_key'],
            (string) $validated['domain'],
            (string) ($validated['plugin_slug'] ?? config('services.multibasa.plugin_slug', 'multibasa-pro')),
            (string) ($validated['plugin_version'] ?? '1.0.0'),
            isset($validated['wp_version']) ? (string) $validated['wp_version'] : null,
            isset($validated['php_version']) ? (string) $validated['php_version'] : null,
        );

        return response()->json($res['body'], $res['http_status']);
    }

    public function deactivate(Request $request): JsonResponse
    {
        if ($request->query->has('license_key')) {
            return response()->json([
                'ok' => false,
                'code' => 'query_key_forbidden',
                'message' => 'Kirim license_key hanya melalui JSON body POST (bukan URL query string).',
            ], 400);
        }

        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'domain' => ['required', 'string', 'max:255'],
            'plugin_slug' => ['nullable', 'string', 'max:64'],
        ]);

        $res = $this->licenses->deactivate(
            (string) $validated['license_key'],
            (string) $validated['domain'],
            (string) ($validated['plugin_slug'] ?? config('services.multibasa.plugin_slug', 'multibasa-pro')),
        );

        return response()->json($res['body'], $res['http_status']);
    }

    public function validateLicense(Request $request): JsonResponse
    {
        if ($request->query->has('license_key')) {
            return response()->json([
                'ok' => false,
                'code' => 'query_key_forbidden',
                'message' => 'Kirim license_key hanya melalui JSON body POST (bukan URL query string).',
            ], 400);
        }

        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'domain' => ['required', 'string', 'max:255'],
            'plugin_slug' => ['nullable', 'string', 'max:64'],
            'plugin_version' => ['nullable', 'string', 'max:32'],
        ]);

        $res = $this->licenses->validate(
            (string) $validated['license_key'],
            (string) $validated['domain'],
            (string) ($validated['plugin_slug'] ?? config('services.multibasa.plugin_slug', 'multibasa-pro')),
            (string) ($validated['plugin_version'] ?? '1.0.0'),
        );

        return response()->json($res['body'], $res['http_status']);
    }
}
