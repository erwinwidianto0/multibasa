<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mail\SeoPerformanceReportMail;
use App\Models\User;
use App\Services\MailConfigService;
use App\Services\Seo\ContentSeoTransformer;
use App\Services\Seo\SeoAnalyzerService;
use App\Services\Seo\SeoSettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

final class SendSeoReportCommand extends Command
{
    protected $signature = 'multibasa:seo-report {--force : Send regardless of schedule flag}';

    protected $description = 'Send scheduled Rank Math-style SEO Performance Email Report via configured SMTP.';

    public function handle(SeoSettingsService $seo, SeoAnalyzerService $analyzer, ContentSeoTransformer $transformer): int
    {
        $settings = $seo->allSettings();
        $enabled = ! empty($settings['seo_report_enabled']) && $settings['seo_report_enabled'] === '1';

        if (! $enabled && ! $this->option('force')) {
            return self::SUCCESS;
        }

        $recipient = trim((string) ($settings['seo_report_email'] ?? ''));
        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $recipient = (string) (User::query()->where('is_admin', true)->value('email') ?? '');
        }

        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return self::SUCCESS;
        }

        MailConfigService::apply();
        $audit = $analyzer->auditSite();
        $links = $transformer->analyzeSiteLinks();

        Mail::to($recipient)->send(new SeoPerformanceReportMail($audit, $links['totals']));

        if ($this->output !== null) {
            $this->info("Laporan SEO dikirim ke {$recipient} (Skor: {$audit['score']}/100).");
        }

        return self::SUCCESS;
    }
}
