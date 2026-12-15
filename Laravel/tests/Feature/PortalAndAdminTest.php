<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalAndAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_portal_isolation_revoke_domain_and_invoice_access(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $plan = Plan::query()->where('slug', 'business')->firstOrFail();

        $order = Order::query()->create([
            'order_number' => 'MB-INV-001',
            'user_id' => $owner->id,
            'plan_id' => $plan->id,
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'gateway' => Order::GATEWAY_MIDTRANS,
            'amount_idr' => 499000,
            'payable_amount_idr' => 499000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $license = License::query()->create([
            'order_id' => $order->id,
            'user_id' => $owner->id,
            'plan_id' => $plan->id,
            'license_key' => 'MLBS-PORT-1111-2222-3333',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 5,
            'expires_at' => now()->addYear(),
        ]);

        $activation = LicenseActivation::query()->create([
            'license_id' => $license->id,
            'domain' => 'tokoowner.id',
            'is_local' => false,
            'plugin_slug' => 'multibasa-pro',
            'plugin_version' => '1.0.0',
            'activated_at' => now(),
            'last_seen_at' => now(),
        ]);

        // Guest redirected to login
        $this->get('/dashboard')->assertRedirect('/login');

        // Guest viewing public /orders/{orderNumber} MUST only see masked license key (never full plaintext key!)
        $this->get(route('orders.show', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertDontSee('MLBS-PORT-1111-2222-3333')
            ->assertSee('MLBS-••••-••••-••••-3333');

        // Authenticated owner viewing /orders/{orderNumber} sees their full license key
        $this->actingAs($owner)
            ->get(route('orders.show', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertSee('MLBS-PORT-1111-2222-3333');

        // Other user blocked from owner's invoice and domain revoke (403)
        $this->actingAs($other)->get(route('portal.orders.invoice', ['order' => $order->id]))->assertStatus(403);
        $this->actingAs($other)->post(route('portal.activations.revoke', ['activation' => $activation->id]))->assertStatus(403);

        // Owner sees dashboard, invoice, and can revoke domain
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('MLBS-PORT-1111-2222-3333');
        $this->actingAs($owner)->get(route('portal.orders.invoice', ['order' => $order->id]))->assertOk()->assertSee('MB-INV-001');

        // Admin licenses page MUST visibly show both production and local/staging active domains & allow admin revoke
        $localActivation = LicenseActivation::query()->create([
            'license_id' => $license->id,
            'domain' => 'localhost',
            'is_local' => true,
            'plugin_slug' => 'multibasa-pro',
            'plugin_version' => '1.0.0',
            'wp_version' => '7.1.5',
            'activated_at' => now(),
            'last_seen_at' => now(),
        ]);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.licenses'))
            ->assertOk()
            ->assertSee('tokoowner.id')
            ->assertSee('localhost')
            ->assertSee('2 / 5');

        $this->actingAs($admin)
            ->post(route('admin.activations.revoke', ['activation' => $localActivation->id]))
            ->assertRedirect();
        $this->assertNotNull($localActivation->fresh()->deactivated_at);

        $this->actingAs($admin)
            ->get(route('admin.licenses'))
            ->assertOk()
            ->assertSee('1 / 5');

        $this->actingAs($owner)->post(route('portal.activations.revoke', ['activation' => $activation->id]))->assertRedirect();

        $this->assertNotNull($activation->fresh()->deactivated_at);
    }

    public function test_admin_can_upload_pro_release_into_private_disk(): void
    {
        Storage::fake('releases');
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $zip = UploadedFile::fake()->create('multibasa-pro-1.0.0.zip', 50, 'application/zip');

        $this->actingAs($admin)
            ->post(route('admin.releases.store'), [
                'plugin_slug' => 'multibasa-pro',
                'version' => '1.0.0',
                'requires_wp' => '6.4',
                'tested_up_to' => '6.8',
                'requires_php' => '8.0',
                'changelog_html' => '<h4>1.0.0</h4><ul><li>Initial Pro release</li></ul>',
                'zip_file' => $zip,
                'is_published' => 1,
            ])
            ->assertRedirect();

        $release = PluginRelease::query()->where('version', '1.0.0')->firstOrFail();
        Storage::disk('releases')->assertExists($release->zip_path);
        $this->assertSame(64, strlen($release->sha256));

        // Regression test: manifest-only upload with omitted version/requires_wp fields
        $manifest = UploadedFile::fake()->createWithContent(
            'release-manifest.json',
            (string) json_encode(['plugin_slug' => 'multibasa-pro', 'version' => '1.0.1', 'requires_wp' => '6.5', 'requires_php' => '8.1'])
        );
        $zip2 = UploadedFile::fake()->create('multibasa-pro-1.0.1.zip', 50, 'application/zip');

        $this->actingAs($admin)
            ->post(route('admin.releases.store'), [
                'changelog_html' => '<h4>1.0.1</h4><ul><li>Manifest regression check</li></ul>',
                'zip_file' => $zip2,
                'manifest_file' => $manifest,
                'is_published' => 1,
            ])
            ->assertRedirect();

        $rel2 = PluginRelease::query()->where('version', '1.0.1')->firstOrFail();
        $this->assertSame('6.5', $rel2->requires_wp);
        $this->assertSame('8.1', $rel2->requires_php);
    }

    public function test_admin_can_manage_and_delete_coupons(): void
    {
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // 1. Admin views coupons page successfully without route error
        $this->actingAs($admin)
            ->get(lroute('admin.coupons', [], 'id'))
            ->assertOk()
            ->assertSee('Daftar kupon promo aktif');

        // 2. Admin creates a coupon
        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'DISC50',
                'discount_type' => 'percent',
                'discount_value' => 50,
                'max_uses' => 10,
            ])
            ->assertRedirect();

        $coupon = \App\Models\Coupon::query()->where('code', 'DISC50')->firstOrFail();

        // 3. Admin toggles coupon
        $this->actingAs($admin)
            ->post(route('admin.coupons.toggle', ['coupon' => $coupon->id]))
            ->assertRedirect();
        $this->assertFalse((bool) $coupon->fresh()->is_active);

        // 4. Admin deletes coupon
        $this->actingAs($admin)
            ->delete(route('admin.coupons.delete', ['coupon' => $coupon->id]))
            ->assertRedirect();
        $this->assertNull(\App\Models\Coupon::query()->where('code', 'DISC50')->first());
    }

    public function test_all_admin_views_render_with_status_200(): void
    {
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $routes = [
            'admin.index',
            'admin.orders',
            'admin.licenses',
            'admin.bank-accounts',
            'admin.releases',
            'admin.coupons',
            'admin.webhooks',
            'admin.seo',
            'admin.smtp',
            'admin.users',
        ];

        foreach ($routes as $route) {
            $res = $this->actingAs($admin)
                ->get(route($route))
                ->assertOk();
            if ($route === 'admin.index') {
                $res->assertSee('id="adminUserMenuBtn"', false)
                    ->assertSee('id="adminUserMenu"', false)
                    ->assertSee('id="adminNotificationBtn"', false)
                    ->assertSee('id="adminNotificationPanel"', false)
                    ->assertSee('data-sidebar-badge=', false)
                    ->assertSee('arc-um-panel', false)
                    ->assertSee('arc-um-segments', false)
                    ->assertSee('arc-shell-sidebar', false)
                    ->assertSee('arc-shell-topbar', false)
                    ->assertSee('data-arc-rail-toggle', false)
                    ->assertSee('data-arc-sidebar-nav', false)
                    ->assertSee('arc-sidebar-highlight', false)
                    ->assertSee('arc-sidebar-item', false)
                    ->assertSee('aria-current="page"', false);
            }
        }
    }

    public function test_customer_portal_uses_studio_layout_and_kpi_bento_cards(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->get(lroute('dashboard', [], 'id'));

        $response->assertOk()
            ->assertSee('MultiBasa Portal')
            ->assertSee('Customer portal')
            ->assertSee('id="portalUserMenuBtn"', false)
            ->assertSee('id="portalUserMenu"', false)
            ->assertSee('id="portalNotificationBtn"', false)
            ->assertSee('id="portalNotificationPanel"', false)
            ->assertSee('data-sidebar-badge=', false)
            ->assertSee('arc-um-panel', false)
            ->assertSee('arc-um-segments', false)
            ->assertSee('arc-shell-sidebar', false)
            ->assertSee('arc-shell-topbar', false)
            ->assertSee('data-arc-rail-toggle', false)
            ->assertSee('data-arc-sidebar-nav', false)
            ->assertSee('arc-sidebar-highlight', false)
            ->assertSee('arc-sidebar-item', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Ringkasan akun')
            ->assertSee('Lisensi pro saya')
            ->assertSee('Domain terhubung')
            ->assertSee('Riwayat order dan invoice')
            ->assertSee('Profil & Keamanan')
            ->assertSee('Lisensi pro aktif')
            ->assertSee('Domain terhubung')
            ->assertSee('Transaksi selesai')
            ->assertSee('Beli lisensi baru');
    }

    public function test_customer_portal_multi_page_routes_render_with_status_200(): void
    {
        $owner = User::factory()->create();

        $portalRoutes = [
            'dashboard' => 'Ringkasan Akun',
            'portal.licenses' => 'Lisensi Pro Saya',
            'portal.domains' => 'Domain Terhubung',
            'portal.orders' => 'Riwayat Order &amp; Invoice',
            'portal.security' => 'Keamanan &amp; Profil Akun',
        ];

        foreach ($portalRoutes as $routeName => $expectedHeading) {
            $response = $this->actingAs($owner)->get(lroute($routeName, [], 'id'));
            $response->assertOk()
                ->assertSee('MultiBasa Portal')
                ->assertSee($expectedHeading, false);
        }
    }

    public function test_guest_is_redirected_to_login_on_all_portal_routes(): void
    {
        $portalRoutes = [
            'dashboard',
            'portal.licenses',
            'portal.domains',
            'portal.orders',
            'portal.security',
        ];

        foreach ($portalRoutes as $routeName) {
            $this->get(route($routeName))
                ->assertRedirect(route('login'));
        }
    }

    public function test_csrf_token_mismatch_redirects_back_with_friendly_session_expired_message(): void
    {
        $request = \Illuminate\Http\Request::create('/login', 'POST', [
            'email' => 'test@multibasa.id',
            'password' => 'secret123',
        ]);
        $request->headers->set('referer', 'http://localhost/login');
        $session = app('session')->driver('array');
        $request->setLaravelSession($session);

        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render($request, new \Illuminate\Session\TokenMismatchException());

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertTrue($response->isRedirect());
        $this->assertEquals(
            __('auth.csrf_expired', [], 'en'),
            $session->get('status')
        );
    }

    public function test_admin_releases_syncs_from_dist_sorts_semver_and_busts_logo_cache(): void
    {
        Storage::fake('releases');
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // 1. Force-sync directly from dist/release-manifest.json and confirm draft toggle is preserved on unchanged SHA.
        $sync = app(\App\Services\Releases\ReleaseSyncService::class);
        $synced = $sync->syncFromMonorepoDist(true);
        $this->assertNotNull($synced);
        $this->assertSame('multibasa-pro', $synced->plugin_slug);
        $this->assertTrue($synced->is_published);
        Storage::disk('releases')->assertExists($synced->zip_path);

        $synced->update(['is_published' => false]);
        $resynced = $sync->syncFromMonorepoDist(true);
        $this->assertNotNull($resynced);
        $this->assertFalse($resynced->fresh()->is_published, 'Unchanged SHA resync must preserve manual Draft state');
        $synced->update(['is_published' => true]);

        // 2. Verify /admin/releases calls syncFromMonorepoDist() and sorts by semantic version descending.
        PluginRelease::query()->create([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.0.9',
            'zip_path' => 'multibasa-pro-1.0.9.zip',
            'sha256' => str_repeat('a', 64),
            'requires_wp' => '6.4',
            'tested_up_to' => '7.2',
            'requires_php' => '8.0',
            'changelog_html' => '<ul><li>Old</li></ul>',
            'is_published' => true,
            'published_at' => now()->addMinute(),
        ]);

        $mockSync = $this->mock(\App\Services\Releases\ReleaseSyncService::class);
        $mockSync->shouldReceive('syncFromMonorepoDist')->once()->andReturn($synced);

        $response = $this->actingAs($admin)->get(route('admin.releases'))->assertOk();
        $html = $response->getContent();
        $posNewest = strpos($html, 'multibasa-pro v'.$synced->version);
        $posOlder = strpos($html, 'multibasa-pro v1.0.9');
        $this->assertNotFalse($posNewest);
        $this->assertNotFalse($posOlder);
        $this->assertLessThan($posOlder, $posNewest, 'Releases table must list highest semver first');

        // 3. Verify asset_v() appends ?v=<mtime> on brand logo & favicon to bust Cloudflare 1-year edge cache.
        $this->assertMatchesRegularExpression('/images\/multibasa-logo\.png\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/favicon\.ico\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/images\/favicon-32x32\.png\?v=\d+/', $html);
    }
}
