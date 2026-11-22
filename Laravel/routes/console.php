<?php

declare(strict_types=1);

use App\Services\Releases\ReleaseSyncService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('multibasa:sync-release', function (ReleaseSyncService $sync): void {
    $release = $sync->syncFromMonorepoDist();
    if ($release === null) {
        $this->warn('No dist/release-manifest.json found to synchronize.');

        return;
    }

    $this->info("Synced {$release->plugin_slug} v{$release->version} -> storage/app/private/releases/{$release->zip_path} (sha256={$release->sha256})");
})->purpose('Synchronize the latest built Pro plugin .zip from ../dist/ into Laravel private storage & plugin_releases');

Schedule::command('multibasa:housekeeping')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
