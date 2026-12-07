<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeoSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cannot_access_or_update_seo_settings(): void
    {
        $this->get(route('admin.seo'))->assertRedirect(route('login'));
        $this->post(route('admin.seo.update'), [
            'meta_title' => 'Malicious Update',
        ])->assertRedirect(route('login'));
    }

    public function test_non_admin_user_cannot_access_or_update_seo_settings(): void
    {
        $normalUser = User::factory()->create(['is_admin' => false]);

        $this->actingAs($normalUser)
            ->get(route('admin.seo'))
            ->assertForbidden();

        $this->actingAs($normalUser)
            ->post(route('admin.seo.update'), [
                'meta_title' => 'Malicious Update',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_seo_settings_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(lroute('admin.seo', [], 'id'));
        $response->assertOk();
        $response->assertSee('Dashboard Modul SEO', false);
        $response->assertSee('Modul SEO Rank Math-Style', false);

        $this->actingAs($admin)->get(lroute('admin.seo.meta', [], 'id'))
            ->assertOk()
            ->assertSee('Meta Tag &amp; Judul', false);

        $this->actingAs($admin)->get(lroute('admin.seo.scripts', [], 'id'))
            ->assertOk()
            ->assertSee('Injeksi Kode Header &amp; Footer', false);
    }

    public function test_admin_can_update_seo_settings_and_flush_cache(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $payload = [
            'meta_title' => 'MultiBasa Official: Solusi Terjemahan WordPress BYOK',
            'meta_description' => 'Deskripsi SEO resmi MultiBasa untuk pengoptimalan mesin pencari Google.',
            'meta_keywords' => 'wordpress, multibasa, byok, penerjemah ai',
            'robots_indexing' => 'index, follow',
            'canonical_base_url' => 'https://multibasa.com',
            'og_image_url' => 'https://multibasa.com/images/og-share.png',
            'custom_head_code' => '<script>console.log("analytics head");</script>',
            'custom_body_open_code' => '<noscript><iframe src="https://example.com/ns"></iframe></noscript>',
            'custom_footer_code' => '<script>console.log("footer chat widget");</script>',
        ];

        $response = $this->actingAs($admin)->post(lroute('admin.seo.update', [], 'id'), $payload);
        $response->assertRedirect(lroute('admin.seo', [], 'id'));
        $response->assertSessionHas('status', 'Konfigurasi SEO dan skrip web berhasil disimpan.');

        $this->assertDatabaseHas('site_settings', [
            'key' => 'meta_title',
            'value' => 'MultiBasa Official: Solusi Terjemahan WordPress BYOK',
        ]);

        $this->assertDatabaseHas('site_settings', [
            'key' => 'custom_head_code',
            'value' => '<script>console.log("analytics head");</script>',
        ]);

        // Verify SiteSetting::allCached() returns fresh cached data
        $cached = SiteSetting::allCached();
        $this->assertSame('MultiBasa Official: Solusi Terjemahan WordPress BYOK', $cached['meta_title']);
        $this->assertSame('<script>console.log("analytics head");</script>', $cached['custom_head_code']);
    }

    public function test_storefront_renders_custom_seo_meta_tags_and_scripts(): void
    {
        SiteSetting::set('meta_title', 'MultiBasa Title Test');
        SiteSetting::set('meta_description', 'Deskripsi unik untuk pengujian SEO storefront.');
        SiteSetting::set('robots_indexing', 'noindex, follow');
        SiteSetting::set('canonical_base_url', 'https://multibasa.com');
        SiteSetting::set('og_image_url', 'https://multibasa.com/images/custom-og.png');
        SiteSetting::set('custom_head_code', '<meta name="google-site-verification" content="verify_token_123">');
        SiteSetting::set('custom_body_open_code', '<div id="gtm-body-wrapper">GTM</div>');
        SiteSetting::set('custom_footer_code', '<div id="custom-footer-chat">CHAT</div>');

        $response = $this->get(lroute('home', [], 'id'));
        $response->assertOk();

        // Verify Meta Tags & Open Graph
        $response->assertSee('<meta name="description" content="Deskripsi unik untuk pengujian SEO storefront.">', false);
        $response->assertSee('<meta name="robots" content="noindex, follow">', false);
        $response->assertSee('<link rel="canonical" href="https://multibasa.com/id">', false);
        $response->assertSee('<meta property="og:image" content="https://multibasa.com/images/custom-og.png">', false);

        // Verify Injected Custom Codes
        $response->assertSee('<meta name="google-site-verification" content="verify_token_123">', false);
        $response->assertSee('<div id="gtm-body-wrapper">GTM</div>', false);
        $response->assertSee('<div id="custom-footer-chat">CHAT</div>', false);
    }

    public function test_login_and_storefront_render_gracefully_when_site_settings_table_is_missing(): void
    {
        SiteSetting::flushCache();
        \Illuminate\Support\Facades\Schema::dropIfExists('site_settings');

        // Visiting /login should never throw a 500 QueryException even if site_settings table is missing
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee('Sign In to Customer Portal', false);

        // Visiting home should also render with standard fallback SEO values
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('MultiBasa', false);
    }

    public function test_admin_index_and_navigation_render_with_status_200(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(lroute('admin.index', [], 'id'));
        $response->assertOk();
        $response->assertSee('Ringkasan Admin', false);
        $response->assertSee('Pengaturan', false);
        $response->assertSee('SMTP', false);
        $response->assertSee('SEO', false);
    }
}
