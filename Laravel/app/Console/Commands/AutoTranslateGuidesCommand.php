<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\TranslateMissingGuideLocalesJob;
use App\Services\Ai\AiTranslatorService;
use App\Services\GuideHtmlSanitizer;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Console\Command;

class AutoTranslateGuidesCommand extends Command
{
    protected $signature = 'multibasa:auto-translate-guides
                            {--guide= : Optional specific Guide ID to translate}
                            {--limit=18 : Maximum guide-locale pairs to translate in this run}
                            {--force : Run even if background auto-translate setting is disabled}';

    protected $description = 'Translate missing target-language versions of published guides in the background via BYOK AI';

    public function handle(
        AiTranslatorService $ai,
        GuideHtmlSanitizer $sanitizer,
        SeoSettingsService $seo,
    ): int {
        $guideOpt = $this->option('guide');
        $guideId = is_scalar($guideOpt) && ctype_digit((string) $guideOpt) ? (int) $guideOpt : null;
        $limit = max(1, min(90, (int) $this->option('limit')));
        $force = (bool) $this->option('force');

        $job = new TranslateMissingGuideLocalesJob($guideId, $limit, $force);
        $result = $job->handle($ai, $sanitizer, $seo);

        if (isset($result['skipped'])) {
            $this->line('Skipped background auto-translate (' . $result['skipped'] . ').');

            return self::SUCCESS;
        }

        $this->info("Background auto-translate finished: translated={$result['translated']}, failed={$result['failed']}.");

        return self::SUCCESS;
    }
}
