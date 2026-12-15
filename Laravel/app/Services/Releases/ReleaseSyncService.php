<?php

declare(strict_types=1);

namespace App\Services\Releases;

use App\Models\PluginRelease;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps Laravel's private Pro release storage & `plugin_releases` table automatically
 * synchronized with the monorepo `../dist/release-manifest.json` whenever present.
 *
 * Safe no-op in standalone production deployments without a sibling `../dist/` build folder.
 */
class ReleaseSyncService
{
    public function syncFromMonorepoDist(bool $force = false): ?PluginRelease
    {
        if (! $force && app()->runningUnitTests()) {
            return null;
        }

        $candidates = [
            base_path('dist'),
            dirname(base_path()).DIRECTORY_SEPARATOR.'dist',
        ];

        $distDir = null;
        $manifestPath = null;
        foreach ($candidates as $candidate) {
            $testManifest = $candidate.DIRECTORY_SEPARATOR.'release-manifest.json';
            if (is_file($testManifest) && is_readable($testManifest)) {
                $distDir = $candidate;
                $manifestPath = $testManifest;
                break;
            }
        }

        if ($distDir === null || $manifestPath === null) {
            return null;
        }

        $raw = file_get_contents($manifestPath);
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $manifest = json_decode($raw, true);
        if (! is_array($manifest)) {
            return null;
        }

        $slug = preg_replace('/[^a-z0-9_-]/i', '', (string) ($manifest['plugin_slug'] ?? 'multibasa-pro')) ?? 'multibasa-pro';
        $version = trim((string) ($manifest['version'] ?? ''));
        $zipFile = basename((string) ($manifest['zip_file'] ?? ''));

        if ($slug === '' || $version === '' || $zipFile === '' || ! str_ends_with(strtolower($zipFile), '.zip')) {
            return null;
        }

        $sourceZip = $distDir.DIRECTORY_SEPARATOR.$zipFile;
        if (! is_file($sourceZip) || ! is_readable($sourceZip)) {
            return null;
        }

        $actualSha = hash_file('sha256', $sourceZip);
        if (! is_string($actualSha) || strlen($actualSha) !== 64) {
            return null;
        }

        $existing = PluginRelease::query()
            ->where('plugin_slug', $slug)
            ->where('version', $version)
            ->first();

        $disk = Storage::disk('releases');
        $targetRelPath = $zipFile;
        $needsCopy = true;

        if ($existing !== null && $disk->exists($existing->zip_path)) {
            $destFullPath = $disk->path($existing->zip_path);
            if (is_file($destFullPath) && hash_file('sha256', $destFullPath) === $actualSha && $existing->sha256 === $actualSha) {
                $needsCopy = false;
            }
        }

        if ($needsCopy) {
            $stream = fopen($sourceZip, 'rb');
            if ($stream === false) {
                return $existing;
            }
            try {
                $disk->put($targetRelPath, $stream);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("ReleaseSyncService: unable to write {$targetRelPath}: ".$e->getMessage());
            } finally {
                fclose($stream);
            }
        }

        $requiresWp = (string) ($manifest['requires_wp'] ?? '6.4');
        $requiresPhp = (string) ($manifest['requires_php'] ?? '8.0');
        $testedUpTo = (string) ($manifest['tested_up_to'] ?? '7.2');

        if ($existing !== null) {
            $shaChanged = $existing->sha256 !== $actualSha;
            if (
                $shaChanged
                || $existing->zip_path !== $targetRelPath
                || $existing->requires_wp !== $requiresWp
                || $existing->requires_php !== $requiresPhp
                || $existing->tested_up_to !== $testedUpTo
            ) {
                $updates = [
                    'zip_path' => $targetRelPath,
                    'sha256' => $actualSha,
                    'requires_wp' => $requiresWp,
                    'tested_up_to' => $testedUpTo,
                    'requires_php' => $requiresPhp,
                ];
                if ($shaChanged) {
                    $updates['is_published'] = true;
                    $updates['published_at'] = now();
                }
                $existing->forceFill($updates)->save();
            }

            return $existing;
        }

        return PluginRelease::query()->create([
            'plugin_slug' => $slug,
            'version' => $version,
            'zip_path' => $targetRelPath,
            'sha256' => $actualSha,
            'requires_wp' => $requiresWp,
            'tested_up_to' => $testedUpTo,
            'requires_php' => $requiresPhp,
            'changelog_html' => '<ul><li>Rilis otomatis tersinkronisasi dari build MultiBasa Pro terbaru.</li></ul>',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }
}
