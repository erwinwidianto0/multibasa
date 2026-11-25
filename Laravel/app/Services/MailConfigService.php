<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class MailConfigService
{
    /**
     * Apply dynamic mail configuration from site_settings to Laravel config runtime.
     */
    public static function apply(): void
    {
        try {
            $settings = SiteSetting::allCached();
        } catch (\Throwable) {
            return;
        }

        $mailer = !empty($settings['mail_mailer']) ? (string) $settings['mail_mailer'] : null;
        $host = !empty($settings['mail_host']) ? (string) $settings['mail_host'] : null;

        if ($mailer !== null) {
            Config::set('mail.default', $mailer);
        }

        if ($host !== null) {
            Config::set('mail.mailers.smtp.host', $host);
            Config::set('mail.mailers.smtp.port', (int) ($settings['mail_port'] ?? 587));
            Config::set('mail.mailers.smtp.username', !empty($settings['mail_username']) ? (string) $settings['mail_username'] : null);

            if (!empty($settings['mail_password'])) {
                Config::set('mail.mailers.smtp.password', (string) $settings['mail_password']);
            }

            $encryption = !empty($settings['mail_encryption']) ? strtolower((string) $settings['mail_encryption']) : 'tls';
            Config::set('mail.mailers.smtp.encryption', $encryption === 'none' ? null : $encryption);
        }

        if (!empty($settings['mail_from_address'])) {
            Config::set('mail.from.address', (string) $settings['mail_from_address']);
        }

        if (!empty($settings['mail_from_name'])) {
            Config::set('mail.from.name', (string) $settings['mail_from_name']);
        }

        try {
            Mail::purge('smtp');
        } catch (\Throwable) {
            // Silently ignore if mail driver is not initialized yet
        }
    }
}
