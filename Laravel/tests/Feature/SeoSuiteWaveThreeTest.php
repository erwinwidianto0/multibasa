<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SeoTrackedKeyword;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoSuiteWaveThreeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->customer = User::factory()->create(['is_admin' => false]);
    }

    public function test_guest_and_customer_cannot_access_gsc_analytics(): void
    {
        $this->get('/admin/seo/analytics')->assertRedirect('/login');
        $this->actingAs($this->customer)->get('/admin/seo/analytics')->assertForbidden();
    }

    public function test_admin_can_configure_gsc_oauth_connect_sync_inspect_and_track_keywords(): void
    {
        // 1. Save BYOK OAuth credentials
        $this->actingAs($this->admin)
            ->post('/admin/seo/analytics/config', [
                'client_id' => '123456-test.apps.googleusercontent.com',
                'client_secret' => 'GOCSPX-super-secret-value',
                'site_url' => 'sc-domain:multibasa.com',
                'ga4_property_id' => '987654321',
            ])
            ->assertRedirect('/admin/seo/analytics');

        $storedSecret = (string) SiteSetting::get('seo_gsc_client_secret', '');
        $this->assertNotSame('', $storedSecret);
        $this->assertNotSame('GOCSPX-super-secret-value', $storedSecret);

        // Secret never leaked in HTML
        $this->actingAs($this->admin)
            ->get('/admin/seo/analytics')
            ->assertOk()
            ->assertSee('123456-test.apps.googleusercontent.com')
            ->assertDontSee('GOCSPX-super-secret-value');

        // 2. OAuth redirect sets state & redirects to Google
        $redirectResp = $this->actingAs($this->admin)->get('/admin/seo/analytics/oauth/redirect');
        $redirectResp->assertRedirect();
        $location = (string) $redirectResp->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $location);
        $this->assertStringContainsString('webmasters.readonly', $location);
        $this->assertStringContainsString('analytics.readonly', $location);

        // 3. OAuth callback rejects invalid state
        $this->actingAs($this->admin)
            ->withSession(['seo_gsc_oauth_state' => 'expected-state'])
            ->get('/admin/seo/analytics/oauth/callback?state=wrong-state&code=abc')
            ->assertRedirect('/admin/seo/analytics')
            ->assertSessionHasErrors('gsc_oauth');

        // 4. OAuth callback exchanges code for encrypted tokens
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.test-access-token',
                'refresh_token' => '1//test-refresh-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/webmasters/v3/sites' => Http::response([
                'siteEntry' => [
                    ['siteUrl' => 'https://multibasa.com/', 'permissionLevel' => 'siteOwner'],
                ],
            ], 200),
            'https://www.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => function ($request) {
                // Simulate 403 on sc-domain: property, forcing automatic fallback to https://multibasa.com/
                if (str_contains($request->url(), rawurlencode('sc-domain:multibasa.com'))) {
                    return Http::response([
                        'error' => ['message' => 'User does not have sufficient permission for site \'sc-domain:multibasa.com\'.'],
                    ], 403);
                }
                $dims = $request->data()['dimensions'] ?? [];
                if ($dims === ['query']) {
                    return Http::response([
                        'rows' => [
                            ['keys' => ['plugin translate wordpress ai'], 'clicks' => 142, 'impressions' => 3200, 'ctr' => 0.0444, 'position' => 3.4],
                        ],
                    ], 200);
                }
                if ($dims === ['page']) {
                    return Http::response([
                        'rows' => [
                            ['keys' => ['https://multibasa.com/fitur'], 'clicks' => 210, 'impressions' => 4500, 'ctr' => 0.0467, 'position' => 4.1],
                        ],
                    ], 200);
                }

                return Http::response([
                    'rows' => [
                        ['clicks' => 520, 'impressions' => 12400, 'ctr' => 0.0419, 'position' => 6.2],
                    ],
                ], 200);
            },
            'https://analyticsdata.googleapis.com/v1beta/properties/987654321:runReport' => Http::response([
                'rows' => [
                    ['metricValues' => [['value' => '890'], ['value' => '640'], ['value' => '2150']]],
                ],
            ], 200),
            'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect' => Http::response([
                'inspectionResult' => [
                    'indexStatusResult' => [
                        'verdict' => 'PASS',
                        'coverageState' => 'Submitted and indexed',
                        'indexingState' => 'INDEXING_ALLOWED',
                        'lastCrawlTime' => '2026-12-03T12:00:00Z',
                        'googleCanonical' => 'https://multibasa.com/fitur',
                    ],
                ],
            ], 200),
            'https://oauth2.googleapis.com/revoke' => Http::response([], 200),
        ]);

        $this->actingAs($this->admin)
            ->withSession(['seo_gsc_oauth_state' => 'valid-state'])
            ->get('/admin/seo/analytics/oauth/callback?state=valid-state&code=auth-code-123')
            ->assertRedirect('/admin/seo/analytics')
            ->assertSessionHas('status');

        // 5. Add a tracked keyword
        $this->actingAs($this->admin)
            ->post('/admin/seo/analytics/keywords', [
                'keyword' => 'plugin translate wordpress ai',
                'target_url' => 'https://multibasa.com/fitur',
                'locale' => 'id',
            ])
            ->assertRedirect('/admin/seo/analytics');

        $kw = SeoTrackedKeyword::query()->where('keyword', 'plugin translate wordpress ai')->firstOrFail();

        // 6. Sync Search Console + GA4 + tracked keywords (even if user had typed sc-domain:, 403 auto-recovers to https://multibasa.com/)
        SiteSetting::set('seo_gsc_site_url', 'sc-domain:multibasa.com');
        $this->actingAs($this->admin)
            ->post('/admin/seo/analytics/sync', ['days' => 28])
            ->assertRedirect('/admin/seo/analytics')
            ->assertSessionHas('status');

        $this->assertSame('https://multibasa.com/', (string) SiteSetting::get('seo_gsc_site_url', ''));

        $kw->refresh();
        $this->assertSame(142, $kw->clicks);
        $this->assertSame(3200, $kw->impressions);
        $this->assertEquals(3.4, $kw->position);

        // 7. Inspect URL indexation
        $this->actingAs($this->admin)
            ->post('/admin/seo/analytics/inspect', [
                'inspection_url' => 'https://multibasa.com/fitur',
            ])
            ->assertRedirect('/admin/seo/analytics')
            ->assertSessionHas('status');

        $this->actingAs($this->admin)
            ->get('/admin/seo/analytics')
            ->assertOk()
            ->assertSee('520')
            ->assertSee('12,400')
            ->assertSee('Submitted and indexed')
            ->assertSee('plugin translate wordpress ai');

        // 8. Delete tracked keyword & disconnect OAuth
        $this->actingAs($this->admin)
            ->delete('/admin/seo/analytics/keywords/' . $kw->id)
            ->assertRedirect('/admin/seo/analytics');
        $this->assertDatabaseMissing('seo_tracked_keywords', ['id' => $kw->id]);

        $this->actingAs($this->admin)
            ->post('/admin/seo/analytics/oauth/disconnect')
            ->assertRedirect('/admin/seo/analytics');
        $this->assertSame('', (string) SiteSetting::get('seo_gsc_access_token', ''));

        // 9. Bing Auto-Submit Index (IndexNow 10 languages) right from /admin/seo/analytics
        $capturedBingUrls = [];
        Http::fake([
            'https://api.indexnow.org/indexnow' => function ($request) use (&$capturedBingUrls) {
                $capturedBingUrls = (array) ($request->data()['urlList'] ?? []);

                return Http::response([], 200);
            },
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/seo/webmaster/indexnow-key', ['redirect_to' => 'analytics'])
            ->assertRedirect('/admin/seo/analytics');

        $this->actingAs($this->admin)
            ->post('/admin/seo/webmaster/indexnow-ping', [
                'mode' => 'all_published',
                'redirect_to' => 'analytics',
            ])
            ->assertRedirect('/admin/seo/analytics')
            ->assertSessionHas('status');

        $joined = implode("\n", $capturedBingUrls);
        $this->assertNotEmpty($capturedBingUrls);
        $this->assertStringContainsString('/features', $joined);
        $this->assertStringContainsString('/id/fitur', $joined);
        $this->assertStringContainsString('/ja', $joined);
        $this->assertStringContainsString('/ar', $joined);
    }
}
