<?php

declare(strict_types=1);

namespace App\Services\Licensing;

use App\Models\FreeInstallation;
use App\Models\License;
use App\Models\LicenseActivation;
use Illuminate\Support\Facades\DB;

final class LicenseService
{
    public function __construct(
        private readonly DomainNormalizer $normalizer,
    ) {}

    /**
     * Activate a license key for a domain with strict quota enforcement across all domains.
     *
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function activate(
        string $licenseKey,
        string $rawDomain,
        string $pluginSlug,
        string $pluginVersion = '1.0.0',
        ?string $wpVersion = null,
        ?string $phpVersion = null,
    ): array {
        $key = strtoupper(trim($licenseKey));
        $domain = $this->normalizer->normalize($rawDomain);

        if ($domain === '') {
            return [
                'http_status' => 422,
                'body' => [
                    'ok' => false,
                    'code' => 'invalid_domain',
                    'message' => 'Format domain tidak valid.',
                ],
            ];
        }

        return DB::transaction(function () use ($key, $domain, $pluginSlug, $pluginVersion, $wpVersion, $phpVersion): array {
            $license = License::query()
                ->with('plan')
                ->where('license_key', $key)
                ->lockForUpdate()
                ->first();

            if ($license === null) {
                return [
                    'http_status' => 404,
                    'body' => [
                        'ok' => false,
                        'code' => 'invalid_key',
                        'message' => 'License key tidak ditemukan.',
                    ],
                ];
            }

            if ($license->isRevoked()) {
                return [
                    'http_status' => 403,
                    'body' => [
                        'ok' => false,
                        'code' => 'license_revoked',
                        'message' => 'Lisensi ini telah dicabut.',
                    ],
                ];
            }

            if ($license->isExpired()) {
                if ($license->status !== License::STATUS_EXPIRED) {
                    $license->update(['status' => License::STATUS_EXPIRED]);
                }

                return [
                    'http_status' => 403,
                    'body' => [
                        'ok' => false,
                        'code' => 'license_expired',
                        'message' => 'Masa aktif lisensi telah berakhir. Perpanjang di Customer Portal.',
                    ],
                ];
            }

            $isLocal = $this->normalizer->isLocalOrStaging($domain);

            $existing = LicenseActivation::query()
                ->where('license_id', $license->id)
                ->where('domain', $domain)
                ->where('plugin_slug', $pluginSlug)
                ->first();

            $alreadyActive = $existing !== null && $existing->deactivated_at === null;
            $activeUsed = $license->activeActivationsCount();

            if (! $alreadyActive && ! $license->isUnlimited() && $activeUsed >= $license->max_activations) {
                return [
                    'http_status' => 409,
                    'body' => [
                        'ok' => false,
                        'code' => 'activation_limit_reached',
                        'message' => sprintf(
                            'Kuota domain aktif penuh (%d/%d). Lepas domain lama di Customer Portal atau WP Admin terlebih dahulu.',
                            $activeUsed,
                            $license->max_activations
                        ),
                    ],
                ];
            }

            $now = now();
            if ($existing !== null) {
                $existing->update([
                    'is_local' => $isLocal,
                    'plugin_version' => $pluginVersion,
                    'wp_version' => $wpVersion,
                    'php_version' => $phpVersion,
                    'activated_at' => $existing->deactivated_at !== null ? $now : $existing->activated_at,
                    'last_seen_at' => $now,
                    'deactivated_at' => null,
                ]);
            } else {
                LicenseActivation::query()->create([
                    'license_id' => $license->id,
                    'domain' => $domain,
                    'is_local' => $isLocal,
                    'plugin_slug' => $pluginSlug,
                    'plugin_version' => $pluginVersion,
                    'wp_version' => $wpVersion,
                    'php_version' => $phpVersion,
                    'activated_at' => $now,
                    'last_seen_at' => $now,
                ]);
            }

            try {
                FreeInstallation::markUpgradedByDomain($domain);
            } catch (\Throwable) {
                // Non-critical telemetry upgrade marker must never disrupt Pro activation.
            }

            return [
                'http_status' => 200,
                'body' => $this->buildActivePayload($license, $isLocal),
            ];
        });
    }

    /**
     * Soft-deactivate an activated domain so the slot is immediately freed for migration.
     *
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function deactivate(string $licenseKey, string $rawDomain, string $pluginSlug): array
    {
        $key = strtoupper(trim($licenseKey));
        $domain = $this->normalizer->normalize($rawDomain);

        $license = License::query()->where('license_key', $key)->first();
        if ($license === null) {
            return [
                'http_status' => 404,
                'body' => [
                    'ok' => false,
                    'code' => 'invalid_key',
                    'message' => 'License key tidak ditemukan.',
                ],
            ];
        }

        LicenseActivation::query()
            ->where('license_id', $license->id)
            ->where('domain', $domain)
            ->where('plugin_slug', $pluginSlug)
            ->whereNull('deactivated_at')
            ->update(['deactivated_at' => now()]);

        return [
            'http_status' => 200,
            'body' => [
                'ok' => true,
                'status' => 'deactivated',
                'activations_used' => $license->activeActivationsCount(),
                'max_activations' => $license->isUnlimited() ? 9999 : (int) $license->max_activations,
            ],
        ];
    }

    /**
     * Daily license validation matching WordPress LicenseClient::validate().
     *
     * @return array{http_status: int, body: array<string, mixed>}
     */
    public function validate(
        string $licenseKey,
        string $rawDomain,
        string $pluginSlug,
        string $pluginVersion = '1.0.0',
    ): array {
        $key = strtoupper(trim($licenseKey));
        $domain = $this->normalizer->normalize($rawDomain);

        $license = License::query()->with('plan')->where('license_key', $key)->first();
        if ($license === null) {
            return [
                'http_status' => 404,
                'body' => [
                    'ok' => false,
                    'code' => 'invalid_key',
                    'status' => 'invalid',
                    'message' => 'License key tidak ditemukan.',
                ],
            ];
        }

        if ($license->isRevoked()) {
            return [
                'http_status' => 403,
                'body' => [
                    'ok' => false,
                    'code' => 'revoked',
                    'status' => 'revoked',
                    'message' => 'Lisensi telah dicabut.',
                ],
            ];
        }

        if ($license->isExpired()) {
            if ($license->status !== License::STATUS_EXPIRED) {
                $license->update(['status' => License::STATUS_EXPIRED]);
            }

            return [
                'http_status' => 403,
                'body' => [
                    'ok' => false,
                    'code' => 'expired',
                    'status' => 'expired',
                    'expires_at' => $license->expires_at?->toIso8601String(),
                    'message' => 'Masa aktif lisensi telah berakhir.',
                ],
            ];
        }

        $activation = LicenseActivation::query()
            ->where('license_id', $license->id)
            ->where('domain', $domain)
            ->where('plugin_slug', $pluginSlug)
            ->whereNull('deactivated_at')
            ->first();

        if ($activation === null) {
            return [
                'http_status' => 403,
                'body' => [
                    'ok' => false,
                    'code' => 'domain_not_activated',
                    'status' => 'inactive',
                    'message' => 'Domain ini belum atau tidak lagi aktif pada lisensi tersebut.',
                ],
            ];
        }

        $activation->update([
            'plugin_version' => $pluginVersion,
            'last_seen_at' => now(),
        ]);

        return [
            'http_status' => 200,
            'body' => $this->buildActivePayload($license, (bool) $activation->is_local),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildActivePayload(License $license, bool $isLocal): array
    {
        $checkedAt = time();
        $planSlug = $license->plan?->slug ?? 'personal';
        $features = is_array($license->plan?->features) ? $license->plan->features : [];
        $used = $license->activeActivationsCount();
        $max = $license->isUnlimited() ? 9999 : (int) $license->max_activations;

        $secret = (string) config('services.multibasa.license_hmac_secret', '');
        if ($secret === '') {
            $secret = (string) config('app.key', 'multibasa-fallback');
        }

        $sigPayload = implode('|', [
            $license->license_key,
            $license->status,
            $planSlug,
            (string) $checkedAt,
        ]);

        return [
            'ok' => true,
            'status' => License::STATUS_ACTIVE,
            'plan' => $planSlug,
            'features' => $features,
            'activations_used' => $used,
            'max_activations' => $max,
            'is_local' => $isLocal,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'checked_at' => $checkedAt,
            'signature' => hash_hmac('sha256', $sigPayload, $secret),
        ];
    }
}
