<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class MailConfigService
{
    /**
     * Apply dynamic mail configuration from site_settings to Laravel config runtime.
     */
    public static function apply(): void
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return;
            }

            $settings = SiteSetting::allCached();
        } catch (\Throwable) {
            return;
        }

        $mailer = !empty($settings['mail_mailer']) ? (string) $settings['mail_mailer'] : 'smtp';
        $host = !empty($settings['mail_host']) ? (string) $settings['mail_host'] : null;

        Config::set('mail.default', $mailer);

        if ($host !== null) {
            $port = (int) ($settings['mail_port'] ?? 587);
            $encryption = !empty($settings['mail_encryption']) ? strtolower((string) $settings['mail_encryption']) : 'tls';

            Config::set('mail.mailers.smtp.transport', 'smtp');
            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', $port);
            Config::set('mail.mailers.smtp.username', !empty($settings['mail_username']) ? (string) $settings['mail_username'] : null);

            if (!empty($settings['mail_password'])) {
                Config::set('mail.mailers.smtp.password', (string) $settings['mail_password']);
            }

            Config::set('mail.mailers.smtp.encryption', $encryption === 'none' ? null : $encryption);
            Config::set('mail.mailers.smtp.scheme', $encryption === 'ssl' || $port === 465 ? 'smtps' : null);
        }

        $fromAddress = !empty($settings['mail_from_address'])
            ? (string) $settings['mail_from_address']
            : (!empty($settings['mail_username']) && filter_var((string) $settings['mail_username'], FILTER_VALIDATE_EMAIL)
                ? (string) $settings['mail_username']
                : (string) config('mail.from.address'));

        if (!empty($fromAddress)) {
            Config::set('mail.from.address', $fromAddress);
        }

        if (!empty($settings['mail_from_name'])) {
            Config::set('mail.from.name', (string) $settings['mail_from_name']);
        }

        try {
            Mail::purge();
            Mail::purge('smtp');
            Mail::purge('sendmail');
            Mail::purge('log');
        } catch (\Throwable) {
            // Silently ignore if mail driver is not initialized yet
        }
    }
}
