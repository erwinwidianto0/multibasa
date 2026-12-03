<?php

declare(strict_types=1);

namespace App\Services\Mcp;

use App\Models\SiteSetting;
use App\Models\User;

/**
 * Manages Admin configuration and SHA-256 Bearer token verification for the built-in MCP server.
 */
class McpSettingsService
{
    public const KEY_ENABLED = 'mcp_enabled';
    public const KEY_TOKEN_HASH = 'mcp_token_hash';
    public const KEY_TOKEN_HINT = 'mcp_token_hint';
    public const KEY_TOKEN_CREATED_AT = 'mcp_token_created_at';
    public const KEY_DEFAULT_USER_ID = 'mcp_default_user_id';
    public const KEY_ALLOW_PUBLISH = 'mcp_allow_publish';
    public const KEY_ALLOW_UPDATE = 'mcp_allow_update';
    public const KEY_ALLOW_DELETE = 'mcp_allow_delete';
    public const KEY_AUTO_TRANSLATE = 'mcp_auto_translate';

    /**
     * @return array{
     *     enabled: bool,
     *     has_token: bool,
     *     is_ready: bool,
     *     token_hint: string,
     *     token_created_at: string,
     *     default_user_id: int|null,
     *     allow_publish: bool,
     *     allow_update: bool,
     *     allow_delete: bool,
     *     auto_translate: bool
     * }
     */
    public function getPublicConfig(): array
    {
        $enabled = SiteSetting::get(self::KEY_ENABLED, '0') === '1';
        $tokenHash = trim((string) SiteSetting::get(self::KEY_TOKEN_HASH, ''));
        $hasToken = $tokenHash !== '';
        $defaultUserRaw = trim((string) SiteSetting::get(self::KEY_DEFAULT_USER_ID, ''));
        $defaultUserId = ctype_digit($defaultUserRaw) ? (int) $defaultUserRaw : null;

        return [
            'enabled' => $enabled,
            'has_token' => $hasToken,
            'is_ready' => $enabled && $hasToken,
            'token_hint' => (string) SiteSetting::get(self::KEY_TOKEN_HINT, ''),
            'token_created_at' => (string) SiteSetting::get(self::KEY_TOKEN_CREATED_AT, ''),
            'default_user_id' => $defaultUserId,
            'allow_publish' => SiteSetting::get(self::KEY_ALLOW_PUBLISH, '1') === '1',
            'allow_update' => SiteSetting::get(self::KEY_ALLOW_UPDATE, '1') === '1',
            'allow_delete' => SiteSetting::get(self::KEY_ALLOW_DELETE, '0') === '1',
            'auto_translate' => SiteSetting::get(self::KEY_AUTO_TRANSLATE, '1') === '1',
        ];
    }

    public function isEnabled(): bool
    {
        return SiteSetting::get(self::KEY_ENABLED, '0') === '1';
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveConfig(array $input): void
    {
        SiteSetting::set(self::KEY_ENABLED, ! empty($input['enabled']) ? '1' : '0');
        SiteSetting::set(self::KEY_ALLOW_PUBLISH, ! empty($input['allow_publish']) ? '1' : '0');
        SiteSetting::set(self::KEY_ALLOW_UPDATE, ! empty($input['allow_update']) ? '1' : '0');
        SiteSetting::set(self::KEY_ALLOW_DELETE, ! empty($input['allow_delete']) ? '1' : '0');
        SiteSetting::set(self::KEY_AUTO_TRANSLATE, ! empty($input['auto_translate']) ? '1' : '0');

        $defaultUserId = ! empty($input['default_user_id']) ? (int) $input['default_user_id'] : null;
        if ($defaultUserId !== null && ! User::query()->where('id', $defaultUserId)->where('is_admin', true)->exists()) {
            $defaultUserId = null;
        }

        SiteSetting::set(self::KEY_DEFAULT_USER_ID, $defaultUserId !== null ? (string) $defaultUserId : '');
    }

    /**
     * Generate a cryptographically random Bearer token, persist its SHA-256 hash,
     * and return the plaintext token once for one-time admin display.
     */
    public function generateToken(): string
    {
        $plain = 'mlbs_mcp_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plain);
        $hint = substr($plain, 0, 12) . '....' . substr($plain, -4);

        SiteSetting::set(self::KEY_TOKEN_HASH, $hash);
        SiteSetting::set(self::KEY_TOKEN_HINT, $hint);
        SiteSetting::set(self::KEY_TOKEN_CREATED_AT, now()->toIso8601String());

        return $plain;
    }

    public function revokeToken(): void
    {
        SiteSetting::set(self::KEY_TOKEN_HASH, '');
        SiteSetting::set(self::KEY_TOKEN_HINT, '');
        SiteSetting::set(self::KEY_TOKEN_CREATED_AT, '');
    }

    public function verifyToken(?string $plainToken): bool
    {
        $candidate = trim((string) ($plainToken ?? ''));
        if ($candidate === '') {
            return false;
        }

        $storedHash = trim((string) SiteSetting::get(self::KEY_TOKEN_HASH, ''));
        if ($storedHash === '') {
            return false;
        }

        return hash_equals($storedHash, hash('sha256', $candidate));
    }

    public function tokenRateLimitBucket(?string $plainToken): string
    {
        $clean = trim((string) ($plainToken ?? ''));

        return $clean === '' ? 'anon' : substr(hash('sha256', $clean), 0, 12);
    }

    public function buildAntigravitySnippet(string $endpointUrl, ?string $plainToken = null): string
    {
        $tokenValue = ($plainToken !== null && trim($plainToken) !== '')
            ? trim($plainToken)
            : 'YOUR_MULTIBASA_MCP_TOKEN';

        $payload = [
            'mcpServers' => [
                'multibasa-guides' => [
                    'type' => 'http',
                    'url' => $endpointUrl,
                    'headers' => [
                        'Authorization' => 'Bearer ' . $tokenValue,
                    ],
                ],
            ],
        ];

        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array{user_id: int|null, name: string}
     */
    public function resolveDefaultAuthor(): array
    {
        $cfg = $this->getPublicConfig();
        $user = null;

        if ($cfg['default_user_id'] !== null) {
            $user = User::query()
                ->where('id', $cfg['default_user_id'])
                ->where('is_admin', true)
                ->first();
        }

        if ($user === null) {
            $user = User::query()->where('is_admin', true)->orderBy('id')->first();
        }

        return [
            'user_id' => $user?->id,
            'name' => $user?->name ?? 'Tim MultiBasa',
        ];
    }
}
