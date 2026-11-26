<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreeInstallation;
use App\Models\LicenseActivation;
use App\Services\Licensing\DomainNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelemetryApiController extends Controller
{
    public function __construct(
        private readonly DomainNormalizer $normalizer,
    ) {}

    /**
     * Record an explicit opt-in heartbeat from a WordPress MultiBasa installation.
     */
    public function ping(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
            'domain' => ['required', 'string', 'max:255'],
            'edition' => ['nullable', 'in:free,pro'],
            'plugin_version' => ['nullable', 'string', 'max:32'],
            'wp_version' => ['nullable', 'string', 'max:32'],
            'php_version' => ['nullable', 'string', 'max:32'],
            'default_locale' => ['nullable', 'string', 'max:24'],
            'target_locales_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'ai_provider' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $domain = $this->normalizer->normalize((string) $validated['domain']);
        if ($domain === '') {
            return response()->json([
                'ok' => false,
                'code' => 'invalid_domain',
                'message' => 'Format domain tidak valid.',
            ], 422);
        }

        FreeInstallation::ensureTableExists();

        $siteHash = strtolower((string) $validated['site_hash']);
        $isLocal = $this->normalizer->isLocalOrStaging($domain);
        $hasActivePro = LicenseActivation::query()
            ->where('domain', $domain)
            ->whereNull('deactivated_at')
            ->exists();

        $requestedStatus = (string) ($validated['status'] ?? FreeInstallation::STATUS_ACTIVE);
        $effectiveStatus = $hasActivePro
            ? FreeInstallation::STATUS_UPGRADED
            : $requestedStatus;

        $now = now();
        $existing = FreeInstallation::query()->where('site_hash', $siteHash)->first();

        $attributes = [
            'domain' => $domain,
            'is_local' => $isLocal,
            'edition' => (string) ($validated['edition'] ?? 'free'),
            'plugin_version' => (string) ($validated['plugin_version'] ?? '1.0.0'),
            'wp_version' => isset($validated['wp_version']) ? (string) $validated['wp_version'] : null,
            'php_version' => isset($validated['php_version']) ? (string) $validated['php_version'] : null,
            'default_locale' => isset($validated['default_locale']) ? (string) $validated['default_locale'] : null,
            'target_locales_count' => (int) ($validated['target_locales_count'] ?? 0),
            'ai_provider' => isset($validated['ai_provider']) ? (string) $validated['ai_provider'] : null,
            'status' => $effectiveStatus,
            'last_seen_at' => $now,
            'deactivated_at' => $effectiveStatus === FreeInstallation::STATUS_INACTIVE ? $now : null,
        ];

        if ($existing !== null) {
            if ($existing->first_seen_at === null) {
                $attributes['first_seen_at'] = $now;
            }
            $existing->update($attributes);
            $record = $existing;
        } else {
            $attributes['site_hash'] = $siteHash;
            $attributes['first_seen_at'] = $now;
            $record = FreeInstallation::query()->create($attributes);
        }

        return response()->json([
            'ok' => true,
            'status' => $record->status,
            'recorded_at' => $now->toIso8601String(),
        ]);
    }

    /**
     * Permanently hard-delete the telemetry record when a site opts out (GDPR / WP.org compliance).
     */
    public function optOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        FreeInstallation::ensureTableExists();

        $deleted = FreeInstallation::query()
            ->where('site_hash', strtolower((string) $validated['site_hash']))
            ->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted > 0,
        ]);
    }
}
