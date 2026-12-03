<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\SeoTrackedKeyword;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * BYOK Google Cloud OAuth 2.0 + Google Search Console API v1 + Optional GA4 Data API v1beta.
 *
 * All OAuth secrets and tokens are encrypted at rest via Laravel Crypt::encryptString() inside
 * `site_settings` and are never exposed in plaintext to templates or JSON responses.
 */
class GoogleSearchConsoleService
{
    public const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    public const REVOKE_ENDPOINT = 'https://oauth2.googleapis.com/revoke';
    public const GSC_API_BASE = 'https://www.googleapis.com/webmasters/v3';
    public const GSC_INSPECT_ENDPOINT = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';
    public const GA4_API_BASE = 'https://analyticsdata.googleapis.com/v1beta';

    /**
     * @return array<string, mixed>
     */
    public function getPublicConfig(): array
    {
        $clientId = trim((string) SiteSetting::get('seo_gsc_client_id', ''));
        $hasSecret = trim((string) SiteSetting::get('seo_gsc_client_secret', '')) !== '';
        $hasToken = trim((string) SiteSetting::get('seo_gsc_access_token', '')) !== ''
            || trim((string) SiteSetting::get('seo_gsc_refresh_token', '')) !== '';
        $siteUrl = trim((string) SiteSetting::get('seo_gsc_site_url', ''));
        $ga4PropertyId = trim((string) SiteSetting::get('seo_ga4_property_id', ''));
        $lastSyncAt = trim((string) SiteSetting::get('seo_gsc_last_sync_at', ''));

        $summaryRaw = (string) SiteSetting::get('seo_gsc_cached_summary', '');
        $summary = json_decode($summaryRaw, true);
        if (! is_array($summary)) {
            $summary = [
                'clicks' => 0,
                'impressions' => 0,
                'ctr' => 0.0,
                'position' => 0.0,
                'days' => 28,
                'top_queries' => [],
                'top_pages' => [],
                'ga4' => null,
            ];
        }

        $inspectionsRaw = (string) SiteSetting::get('seo_gsc_cached_inspections', '');
        $inspections = json_decode($inspectionsRaw, true);
        if (! is_array($inspections)) {
            $inspections = [];
        }

        return [
            'client_id' => $clientId,
            'has_client_secret' => $hasSecret,
            'is_credentials_ready' => $clientId !== '' && $hasSecret,
            'is_connected' => $clientId !== '' && $hasSecret && $hasToken,
            'site_url' => $siteUrl,
            'ga4_property_id' => $ga4PropertyId,
            'last_sync_at' => $lastSyncAt !== '' ? $lastSyncAt : null,
            'summary' => $summary,
            'inspections' => $inspections,
        ];
    }

    /**
     * Save BYOK Google Cloud OAuth credentials and property settings.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveConfig(array $input): void
    {
        $clientId = trim((string) ($input['client_id'] ?? ''));
        $clientSecret = trim((string) ($input['client_secret'] ?? ''));
        $clearSecret = ! empty($input['clear_client_secret']);
        $siteUrl = trim((string) ($input['site_url'] ?? ''));
        $ga4PropertyId = preg_replace('/[^0-9]/', '', (string) ($input['ga4_property_id'] ?? '')) ?? '';

        SiteSetting::set('seo_gsc_client_id', $clientId);
        SiteSetting::set('seo_gsc_site_url', $siteUrl);
        SiteSetting::set('seo_ga4_property_id', $ga4PropertyId);

        if ($clearSecret) {
            SiteSetting::set('seo_gsc_client_secret', '');
            $this->clearTokens();
        } elseif ($clientSecret !== '') {
            SiteSetting::set('seo_gsc_client_secret', Crypt::encryptString($clientSecret));
        }
    }

    public function buildAuthUrl(string $redirectUri, string $state): string
    {
        $cfg = $this->getPublicConfig();
        if (! $cfg['is_credentials_ready']) {
            throw new \RuntimeException((string) __('admin_seo.gsc_err_no_creds'));
        }

        $scopes = ['https://www.googleapis.com/auth/webmasters.readonly'];
        if ($cfg['ga4_property_id'] !== '') {
            $scopes[] = 'https://www.googleapis.com/auth/analytics.readonly';
        }

        $query = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return self::AUTH_ENDPOINT . '?' . $query;
    }

    /**
     * Exchange OAuth authorization code for access + refresh tokens.
     *
     * @return array{ok: bool, message?: string}
     */
    public function exchangeCode(string $code, string $redirectUri): array
    {
        $clientId = trim((string) SiteSetting::get('seo_gsc_client_id', ''));
        $clientSecret = $this->decryptSetting('seo_gsc_client_secret');

        if ($clientId === '' || $clientSecret === '') {
            return ['ok' => false, 'message' => (string) __('admin_seo.gsc_err_no_creds')];
        }

        $resp = Http::asForm()->timeout(20)->post(self::TOKEN_ENDPOINT, [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $resp->successful()) {
            $err = (string) ($resp->json('error_description') ?? $resp->json('error') ?? ('HTTP ' . $resp->status()));

            return ['ok' => false, 'message' => $err];
        }

        $payload = $resp->json();
        $accessToken = trim((string) ($payload['access_token'] ?? ''));
        $refreshToken = trim((string) ($payload['refresh_token'] ?? ''));
        $expiresIn = max(60, (int) ($payload['expires_in'] ?? 3600));

        if ($accessToken === '') {
            return ['ok' => false, 'message' => 'Missing access_token in Google OAuth response.'];
        }

        SiteSetting::set('seo_gsc_access_token', Crypt::encryptString($accessToken));
        SiteSetting::set('seo_gsc_token_expires_at', (string) (time() + $expiresIn - 60));
        if ($refreshToken !== '') {
            SiteSetting::set('seo_gsc_refresh_token', Crypt::encryptString($refreshToken));
        }

        return ['ok' => true];
    }

    public function disconnect(): void
    {
        $token = $this->decryptSetting('seo_gsc_access_token');
        if ($token !== '') {
            try {
                Http::asForm()->timeout(8)->post(self::REVOKE_ENDPOINT, ['token' => $token]);
            } catch (\Throwable) {
                // Best-effort remote revoke.
            }
        }
        $this->clearTokens();
    }

    /**
     * Sync 28-day Search Console totals, top queries, top pages, tracked keywords, and optional GA4 metrics.
     *
     * @return array<string, mixed>
     */
    public function syncSearchAnalytics(int $days = 28): array
    {
        $days = max(7, min(90, $days));
        $token = $this->getValidAccessToken();
        if ($token === null) {
            throw new \RuntimeException((string) __('admin_seo.gsc_err_not_connected'));
        }

        $siteUrl = trim((string) SiteSetting::get('seo_gsc_site_url', ''));
        if ($siteUrl === '') {
            $siteUrl = rtrim((string) config('app.url', 'https://multibasa.com'), '/') . '/';
        }

        $endDate = now()->subDays(2)->format('Y-m-d');
        $startDate = now()->subDays($days + 2)->format('Y-m-d');
        $endpoint = self::GSC_API_BASE . '/sites/' . rawurlencode($siteUrl) . '/searchAnalytics/query';

        // 1. Site totals
        $totalsResp = Http::withToken($token)->timeout(20)->post($endpoint, [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'rowLimit' => 1,
        ]);

        if (! $totalsResp->successful()) {
            $err = (string) ($totalsResp->json('error.message') ?? ('HTTP ' . $totalsResp->status()));
            throw new \RuntimeException('Google Search Console API: ' . $err);
        }

        $totalRow = $totalsResp->json('rows.0') ?? [];
        $totalClicks = (int) round((float) ($totalRow['clicks'] ?? 0));
        $totalImpressions = (int) round((float) ($totalRow['impressions'] ?? 0));
        $avgCtr = round((float) ($totalRow['ctr'] ?? 0) * 100, 2);
        $avgPosition = round((float) ($totalRow['position'] ?? 0), 1);

        // 2. Top queries (up to 100 so tracked keywords match accurately)
        $queriesResp = Http::withToken($token)->timeout(20)->post($endpoint, [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dimensions' => ['query'],
            'rowLimit' => 100,
        ]);
        $rawQueries = $queriesResp->successful() ? (array) ($queriesResp->json('rows') ?? []) : [];
        $topQueries = [];
        $queryLookup = [];
        foreach ($rawQueries as $row) {
            $kw = trim((string) ($row['keys'][0] ?? ''));
            if ($kw === '') {
                continue;
            }
            $entry = [
                'query' => $kw,
                'clicks' => (int) round((float) ($row['clicks'] ?? 0)),
                'impressions' => (int) round((float) ($row['impressions'] ?? 0)),
                'ctr' => round((float) ($row['ctr'] ?? 0) * 100, 2),
                'position' => round((float) ($row['position'] ?? 0), 1),
            ];
            $queryLookup[mb_strtolower($kw)] = $entry;
            if (count($topQueries) < 20) {
                $topQueries[] = $entry;
            }
        }

        // 3. Top pages
        $pagesResp = Http::withToken($token)->timeout(20)->post($endpoint, [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dimensions' => ['page'],
            'rowLimit' => 20,
        ]);
        $rawPages = $pagesResp->successful() ? (array) ($pagesResp->json('rows') ?? []) : [];
        $topPages = [];
        foreach ($rawPages as $row) {
            $url = trim((string) ($row['keys'][0] ?? ''));
            if ($url === '') {
                continue;
            }
            $topPages[] = [
                'page' => $url,
                'clicks' => (int) round((float) ($row['clicks'] ?? 0)),
                'impressions' => (int) round((float) ($row['impressions'] ?? 0)),
                'ctr' => round((float) ($row['ctr'] ?? 0) * 100, 2),
                'position' => round((float) ($row['position'] ?? 0), 1),
            ];
        }

        // 4. Sync tracked keywords
        $updatedKeywords = 0;
        if (SeoTrackedKeyword::ensureTableExists()) {
            foreach (SeoTrackedKeyword::query()->get() as $tracked) {
                $match = $queryLookup[mb_strtolower($tracked->keyword)] ?? null;
                if ($match !== null) {
                    $tracked->previous_position = $tracked->position;
                    $tracked->clicks = $match['clicks'];
                    $tracked->impressions = $match['impressions'];
                    $tracked->ctr = round($match['ctr'] / 100, 4);
                    $tracked->position = $match['position'];
                    $tracked->last_synced_at = now();
                    $tracked->save();
                    $updatedKeywords++;
                }
            }
        }

        // 5. Optional GA4 Data API v1beta summary
        $ga4Metrics = null;
        $ga4PropertyId = trim((string) SiteSetting::get('seo_ga4_property_id', ''));
        if ($ga4PropertyId !== '') {
            $ga4Metrics = $this->fetchGa4Summary($token, $ga4PropertyId, $days);
        }

        $summary = [
            'clicks' => $totalClicks,
            'impressions' => $totalImpressions,
            'ctr' => $avgCtr,
            'position' => $avgPosition,
            'days' => $days,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'top_queries' => $topQueries,
            'top_pages' => $topPages,
            'ga4' => $ga4Metrics,
            'updated_keywords' => $updatedKeywords,
        ];

        $nowIso = now()->toDateTimeString();
        SiteSetting::set('seo_gsc_cached_summary', json_encode($summary, JSON_UNESCAPED_UNICODE) ?: '{}');
        SiteSetting::set('seo_gsc_last_sync_at', $nowIso);

        return $summary;
    }

    /**
     * Inspect a single URL via Google Search Console URL Inspection API.
     *
     * @return array<string, mixed>
     */
    public function inspectUrl(string $inspectionUrl): array
    {
        $token = $this->getValidAccessToken();
        if ($token === null) {
            throw new \RuntimeException((string) __('admin_seo.gsc_err_not_connected'));
        }

        $siteUrl = trim((string) SiteSetting::get('seo_gsc_site_url', ''));
        if ($siteUrl === '') {
            $siteUrl = rtrim((string) config('app.url', 'https://multibasa.com'), '/') . '/';
        }

        $resp = Http::withToken($token)->timeout(20)->post(self::GSC_INSPECT_ENDPOINT, [
            'inspectionUrl' => $inspectionUrl,
            'siteUrl' => $siteUrl,
        ]);

        if (! $resp->successful()) {
            $err = (string) ($resp->json('error.message') ?? ('HTTP ' . $resp->status()));
            throw new \RuntimeException('URL Inspection API: ' . $err);
        }

        $idx = (array) ($resp->json('inspectionResult.indexStatusResult') ?? []);
        $result = [
            'url' => $inspectionUrl,
            'verdict' => (string) ($idx['verdict'] ?? 'NEUTRAL'),
            'coverage_state' => (string) ($idx['coverageState'] ?? 'Unknown'),
            'indexing_state' => (string) ($idx['indexingState'] ?? ''),
            'last_crawl_time' => (string) ($idx['lastCrawlTime'] ?? ''),
            'google_canonical' => (string) ($idx['googleCanonical'] ?? ''),
            'checked_at' => now()->toDateTimeString(),
        ];

        $existingRaw = (string) SiteSetting::get('seo_gsc_cached_inspections', '');
        $existing = json_decode($existingRaw, true);
        if (! is_array($existing)) {
            $existing = [];
        }
        $existing = array_values(array_filter($existing, static fn ($item): bool => is_array($item) && ($item['url'] ?? '') !== $inspectionUrl));
        array_unshift($existing, $result);
        $existing = array_slice($existing, 0, 10);

        SiteSetting::set('seo_gsc_cached_inspections', json_encode($existing, JSON_UNESCAPED_UNICODE) ?: '[]');

        return $result;
    }

    /**
     * @return array{sessions: int, active_users: int, page_views: int}|null
     */
    private function fetchGa4Summary(string $token, string $propertyId, int $days): ?array
    {
        try {
            $resp = Http::withToken($token)->timeout(15)->post(
                self::GA4_API_BASE . '/properties/' . $propertyId . ':runReport',
                [
                    'dateRanges' => [['startDate' => $days . 'daysAgo', 'endDate' => 'today']],
                    'metrics' => [
                        ['name' => 'sessions'],
                        ['name' => 'activeUsers'],
                        ['name' => 'screenPageViews'],
                    ],
                ]
            );
            if (! $resp->successful()) {
                return null;
            }
            $vals = (array) ($resp->json('rows.0.metricValues') ?? []);

            return [
                'sessions' => (int) ($vals[0]['value'] ?? 0),
                'active_users' => (int) ($vals[1]['value'] ?? 0),
                'page_views' => (int) ($vals[2]['value'] ?? 0),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function getValidAccessToken(): ?string
    {
        $accessToken = $this->decryptSetting('seo_gsc_access_token');
        $expiresAt = (int) SiteSetting::get('seo_gsc_token_expires_at', '0');

        if ($accessToken !== '' && ($expiresAt === 0 || $expiresAt > time())) {
            return $accessToken;
        }

        $refreshToken = $this->decryptSetting('seo_gsc_refresh_token');
        $clientId = trim((string) SiteSetting::get('seo_gsc_client_id', ''));
        $clientSecret = $this->decryptSetting('seo_gsc_client_secret');

        if ($refreshToken === '' || $clientId === '' || $clientSecret === '') {
            return $accessToken !== '' ? $accessToken : null;
        }

        $resp = Http::asForm()->timeout(15)->post(self::TOKEN_ENDPOINT, [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (! $resp->successful()) {
            return null;
        }

        $newToken = trim((string) ($resp->json('access_token') ?? ''));
        $expiresIn = max(60, (int) ($resp->json('expires_in') ?? 3600));
        if ($newToken === '') {
            return null;
        }

        SiteSetting::set('seo_gsc_access_token', Crypt::encryptString($newToken));
        SiteSetting::set('seo_gsc_token_expires_at', (string) (time() + $expiresIn - 60));

        return $newToken;
    }

    private function clearTokens(): void
    {
        SiteSetting::set('seo_gsc_access_token', '');
        SiteSetting::set('seo_gsc_refresh_token', '');
        SiteSetting::set('seo_gsc_token_expires_at', '0');
    }

    private function decryptSetting(string $key): string
    {
        $raw = trim((string) SiteSetting::get($key, ''));
        if ($raw === '') {
            return '';
        }
        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return '';
        }
    }
}
