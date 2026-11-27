<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class MailConfigService
{
    /**
     * Resolve the Admin inbox email configured in SMTP / site settings.
     *
     * @param  array<string, mixed>|null  $settings
     */
    public static function resolveAdminRecipient(?array $settings = null): string
    {
        if ($settings === null) {
            try {
                $settings = Schema::hasTable('site_settings') ? SiteSetting::allCached() : [];
            } catch (\Throwable) {
                $settings = [];
            }
        }

        $isHumanInbox = static function (mixed $candidate): bool {
            $email = strtolower(trim((string) ($candidate ?? '')));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return false;
            }
            if ($email === 'hello@example.com') {
                return false;
            }
            $localPart = strstr($email, '@', true) ?: '';

            return ! str_starts_with($localPart, 'noreply')
                && ! str_starts_with($localPart, 'no-reply')
                && ! str_starts_with($localPart, 'do-not-reply');
        };

        $explicit = strtolower(trim((string) ($settings['contact_recipient_email'] ?? '')));
        if ($explicit !== '' && filter_var($explicit, FILTER_VALIDATE_EMAIL) !== false) {
            return $explicit;
        }

        $fromAddr = strtolower(trim((string) ($settings['mail_from_address'] ?? '')));
        if ($isHumanInbox($fromAddr)) {
            return $fromAddr;
        }

        $smtpUsername = strtolower(trim((string) ($settings['mail_username'] ?? '')));
        if ($isHumanInbox($smtpUsername)) {
            return $smtpUsername;
        }

        try {
            if (Schema::hasTable('users')) {
                $adminEmail = strtolower(trim((string) (User::query()
                    ->where('is_admin', true)
                    ->orderBy('id')
                    ->value('email') ?? '')));
                if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) !== false) {
                    return $adminEmail;
                }
            }
        } catch (\Throwable) {
            // Fall through cleanly if database is unavailable
        }

        if ($fromAddr !== '' && filter_var($fromAddr, FILTER_VALIDATE_EMAIL) !== false && $fromAddr !== 'hello@example.com') {
            return $fromAddr;
        }

        $configFallback = strtolower(trim((string) config('mail.from.address', 'support@multibasa.com')));

        return filter_var($configFallback, FILTER_VALIDATE_EMAIL) !== false
            ? $configFallback
            : 'support@multibasa.com';
    }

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
