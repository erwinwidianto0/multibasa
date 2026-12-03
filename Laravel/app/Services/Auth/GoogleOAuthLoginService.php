<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\SiteSetting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Public Google Sign-In (OAuth 2.0 / OpenID Connect) service for /login and /register.
 *
 * Uses strict CSRF `state` verification and requires `email_verified === true` from Google's
 * OpenID Connect UserInfo endpoint before linking or creating any customer account.
 */
class GoogleOAuthLoginService
{
    public const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    public const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    /**
     * @return array{enabled: bool, client_id: string, has_client_secret: bool, is_ready: bool}
     */
    public function getPublicConfig(): array
    {
        $enabled = SiteSetting::get('auth_google_enabled', '0') === '1';
        $clientId = trim((string) SiteSetting::get('auth_google_client_id', ''));
        $hasSecret = trim((string) SiteSetting::get('auth_google_client_secret', '')) !== '';

        if ($clientId === '') {
            $clientId = trim((string) config('services.google_login.client_id', ''));
        }
        if (! $hasSecret) {
            $hasSecret = trim((string) config('services.google_login.client_secret', '')) !== '';
        }

        return [
            'enabled' => $enabled,
            'client_id' => $clientId,
            'has_client_secret' => $hasSecret,
            'is_ready' => $enabled && $clientId !== '' && $hasSecret,
        ];
    }

    public function isReady(): bool
    {
        return $this->getPublicConfig()['is_ready'];
    }

    /**
     * Auto-heal missing google_id / google_email columns on `users` when code is deployed
     * before `php artisan migrate --force` is run on shared/cPanel hosting.
     */
    public function ensureUsersColumnsReady(): bool
    {
        try {
            if (! Schema::hasTable('users')) {
                return false;
            }

            $hasGoogleId = Schema::hasColumn('users', 'google_id');
            $hasGoogleEmail = Schema::hasColumn('users', 'google_email');

            if ($hasGoogleId && $hasGoogleEmail) {
                return true;
            }

            Schema::table('users', function (Blueprint $table) use ($hasGoogleId, $hasGoogleEmail): void {
                if (! $hasGoogleId) {
                    $table->string('google_id', 64)->nullable()->index()->after('email');
                }
                if (! $hasGoogleEmail) {
                    $table->string('google_email', 255)->nullable()->index()->after('google_id');
                }
            });

            return Schema::hasColumn('users', 'google_id') && Schema::hasColumn('users', 'google_email');
        } catch (\Throwable) {
            return Schema::hasColumn('users', 'google_id');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveConfig(array $input): void
    {
        $enabled = ! empty($input['enabled']);
        $clientId = trim((string) ($input['client_id'] ?? ''));
        $clientSecret = trim((string) ($input['client_secret'] ?? ''));
        $clearSecret = ! empty($input['clear_client_secret']);

        SiteSetting::set('auth_google_enabled', $enabled ? '1' : '0');
        SiteSetting::set('auth_google_client_id', $clientId);

        if ($clearSecret) {
            SiteSetting::set('auth_google_client_secret', '');
        } elseif ($clientSecret !== '') {
            SiteSetting::set('auth_google_client_secret', Crypt::encryptString($clientSecret));
        }
    }

    public function hasSeoCredentials(): bool
    {
        $seoClientId = trim((string) SiteSetting::get('seo_gsc_client_id', ''));
        $seoRawSecret = trim((string) SiteSetting::get('seo_gsc_client_secret', ''));

        if ($seoClientId === '' || $seoRawSecret === '') {
            return false;
        }

        try {
            return trim(Crypt::decryptString($seoRawSecret)) !== '';
        } catch (\Throwable) {
            return false;
        }
    }

    public function importFromSeoSettings(): bool
    {
        $seoClientId = trim((string) SiteSetting::get('seo_gsc_client_id', ''));
        $seoRawSecret = trim((string) SiteSetting::get('seo_gsc_client_secret', ''));

        if ($seoClientId === '' || $seoRawSecret === '') {
            return false;
        }

        try {
            $plainSecret = trim(Crypt::decryptString($seoRawSecret));
        } catch (\Throwable) {
            return false;
        }

        if ($plainSecret === '') {
            return false;
        }

        SiteSetting::set('auth_google_enabled', '1');
        SiteSetting::set('auth_google_client_id', $seoClientId);
        SiteSetting::set('auth_google_client_secret', Crypt::encryptString($plainSecret));

        return true;
    }

    public function buildAuthorizationUrl(string $redirectUri, string $state): string
    {
        $cfg = $this->getPublicConfig();
        if (! $cfg['is_ready']) {
            throw new \RuntimeException((string) __('auth.google_not_configured'));
        }

        $query = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return self::AUTH_ENDPOINT . '?' . $query;
    }

    /**
     * Exchange OAuth authorization code and retrieve verified Google profile.
     *
     * @return array{ok: bool, sub?: string, email?: string, name?: string, message?: string}
     */
    public function authenticateFromCode(string $code, string $redirectUri): array
    {
        $cfg = $this->getPublicConfig();
        $clientId = $cfg['client_id'];
        $clientSecret = $this->resolveClientSecret();

        if (! $cfg['enabled'] || $clientId === '' || $clientSecret === '') {
            return ['ok' => false, 'message' => (string) __('auth.google_not_configured')];
        }

        $tokenResp = Http::asForm()->timeout(20)->post(self::TOKEN_ENDPOINT, [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResp->successful()) {
            $err = (string) ($tokenResp->json('error_description') ?? $tokenResp->json('error') ?? ('HTTP ' . $tokenResp->status()));

            return ['ok' => false, 'message' => $err];
        }

        $accessToken = trim((string) ($tokenResp->json('access_token') ?? ''));
        if ($accessToken === '') {
            return ['ok' => false, 'message' => (string) __('auth.google_failed')];
        }

        $userResp = Http::withToken($accessToken)->timeout(15)->get(self::USERINFO_ENDPOINT);
        if (! $userResp->successful()) {
            return ['ok' => false, 'message' => (string) __('auth.google_failed')];
        }

        $profile = $userResp->json();
        $sub = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? ''));
        $emailVerified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        if ($sub === '' || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'message' => (string) __('auth.google_failed')];
        }

        if (! $emailVerified) {
            return ['ok' => false, 'message' => (string) __('auth.google_unverified_email')];
        }

        if ($name === '') {
            $name = strstr($email, '@', true) ?: 'User';
        }

        return [
            'ok' => true,
            'sub' => $sub,
            'email' => $email,
            'name' => $name,
        ];
    }

    private function resolveClientSecret(): string
    {
        $raw = trim((string) SiteSetting::get('auth_google_client_secret', ''));
        if ($raw !== '') {
            try {
                return Crypt::decryptString($raw);
            } catch (\Throwable) {
                return '';
            }
        }

        return trim((string) config('services.google_login.client_secret', ''));
    }
}
