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

Artisan::command('multibasa:housekeeping', function (): int {
    $cmd = new \App\Console\Commands\HousekeepingCommand();
    $cmd->setOutput($this->output);

    return $cmd->handle();
})->purpose('Expire stale pending orders (>24h) and sync expired license statuses');

Artisan::command('multibasa:seo-report {--force : Send regardless of schedule flag}', function (
    \App\Services\Seo\SeoSettingsService $seo,
    \App\Services\Seo\SeoAnalyzerService $analyzer,
    \App\Services\Seo\ContentSeoTransformer $transformer
): int {
    $cmd = new \App\Console\Commands\SendSeoReportCommand();
    $cmd->setLaravel($this->getLaravel());
    $cmd->setInput($this->input);
    $cmd->setOutput($this->output);

    return $cmd->handle($seo, $analyzer, $transformer);
})->purpose('Send scheduled Rank Math-style SEO Performance Email Report via configured SMTP.');

Schedule::command('multibasa:housekeeping')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('multibasa:seo-report')
    ->weeklyOn(1, '08:00')
    ->withoutOverlapping();

Schedule::command('multibasa:auto-translate-guides')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
