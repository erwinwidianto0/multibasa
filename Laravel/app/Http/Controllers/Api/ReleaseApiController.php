<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\PluginRelease;
use App\Services\Licensing\DomainNormalizer;
use App\Services\Releases\ReleaseSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReleaseApiController extends Controller
{
    public function __construct(
        private readonly DomainNormalizer $normalizer,
        private readonly ReleaseSyncService $releaseSync,
    ) {}

    /**
     * POST /api/v1/releases/check (accepts license_key strictly via JSON body, never query strings).
     */
    public function check(Request $request): JsonResponse
    {
        if ($request->query->has('license_key')) {
            return response()->json([
                'ok' => false,
                'code' => 'query_key_forbidden',
                'message' => 'Kirim license_key hanya melalui JSON body POST (bukan URL query string).',
            ], 400);
        }

        $validated = $request->validate([
            'license_key' => ['nullable', 'string', 'max:64'],
            'domain' => ['nullable', 'string', 'max:255'],
            'plugin_slug' => ['nullable', 'string', 'max:64'],
            'current_version' => ['nullable', 'string', 'max:32'],
        ]);

        $this->releaseSync->syncFromMonorepoDist();

        $slug = (string) ($validated['plugin_slug'] ?? config('services.multibasa.plugin_slug', 'multibasa-pro'));
        $release = PluginRelease::latestPublished($slug);

        if ($release === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Belum ada rilis Pro yang dipublikasikan.',
            ], 404);
        }

        $downloadUrl = '';
        $key = strtoupper(trim((string) ($validated['license_key'] ?? '')));
        $domain = $this->normalizer->normalize((string) ($validated['domain'] ?? ''));

        if ($key !== '' && $domain !== '') {
            $license = License::query()->where('license_key', $key)->first();
            if ($license !== null && $license->isUsable()) {
                $activated = LicenseActivation::query()
                    ->where('license_id', $license->id)
                    ->where('domain', $domain)
                    ->where('plugin_slug', $slug)
                    ->whereNull('deactivated_at')
                    ->exists();

                if ($activated) {
                    $downloadUrl = URL::temporarySignedRoute(
                        'api.releases.download',
                        now()->addMinutes(10),
                        ['release' => $release->id, 'lid' => $license->id]
                    );
                }
            }
        }

        return response()->json([
            'ok' => true,
            'slug' => $release->plugin_slug,
            'new_version' => $release->version,
            'requires' => $release->requires_wp,
            'tested' => $release->tested_up_to,
            'requires_php' => $release->requires_php,
            'last_updated' => $release->published_at?->format('Y-m-d H:i:s') ?? $release->updated_at?->format('Y-m-d H:i:s'),
            'download_url' => $downloadUrl,
            'sha256' => $release->sha256,
            'sections' => [
                'description' => 'MultiBasa Pro — Plugin Terjemahan AI WordPress BYOK untuk WooCommerce, Elementor, SEO & Gettext.',
                'changelog' => $release->changelog_html,
            ],
        ]);
    }

    /**
     * GET /api/v1/releases/download/{release} (protected by `signed` middleware; streams from private disk).
     */
    public function download(Request $request, PluginRelease $release): StreamedResponse
    {
        if (! $release->is_published) {
            abort(404, 'Rilis tidak tersedia.');
        }

        $licenseId = (int) $request->query('lid', 0);
        if ($licenseId <= 0) {
            abort(403, 'Parameter lisensi pada tautan unduhan tidak valid.');
        }

        $license = License::query()->find($licenseId);
        if ($license === null || ! $license->isUsable()) {
            abort(403, 'Lisensi tidak lagi aktif untuk mengunduh rilis Pro.');
        }

        $this->releaseSync->syncFromMonorepoDist();
        $release->refresh();

        if (! Storage::disk('releases')->exists($release->zip_path)) {
            abort(404, 'Berkas arsip rilis tidak ditemukan di penyimpanan privat.');
        }

        $filename = $release->plugin_slug.'-'.$release->version.'.zip';

        return Storage::disk('releases')->download($release->zip_path, $filename, [
            'Content-Type' => 'application/zip',
            'X-Checksum-SHA256' => $release->sha256,
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}
