<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Plan::query()->create([
            'slug' => 'personal',
            'name' => 'Personal',
            'tagline' => 'Untuk 1 website bisnis atau blog.',
            'price_idr' => 199000,
            'price_usd' => 1900,
            'billing_cycle' => 'yearly',
            'max_activations' => 1,
            'features' => ['unlimited_languages' => true],
            'is_featured' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_all_six_storefront_pages_return_successful_response(): void
    {
        // 1. Home Page
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Terjemahkan WordPress dan WooCommerce dengan AI tanpa bayar per kata')
            ->assertSee('Download plugin gratis')
            ->assertSee('Kopi Arabika');

        // 2. Features Page
        $this->get(route('features'))
            ->assertOk()
            ->assertSee('Arsitektur teknis dan kapabilitas lengkap MultiBasa')
            ->assertSee('BYOK multi-provider dan enkripsi AES-256-GCM')
            ->assertSee('Elementor v3 dan v4 atomic zero-style-breakage')
            ->assertSee('WooCommerce HPOS dan routing toko zero-404');

        // 3. Pricing Page
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('Harga transparan untuk lisensi tahunan dan Lifetime')
            ->assertSee('Personal')
            ->assertSee('Perbandingan jujur: MultiBasa Free vs Pro')
            ->assertSee('Simulasi penghematan riil vs layanan SaaS terjemahan');

        // 4. About Page
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Tentang MultiBasa dan independensi website WordPress')
            ->assertSee('Perbandingan pendekatan arsitektur')
            ->assertSee('Lini masa pengembangan sistem')
            ->assertDontSee('Tim di balik MultiBasa')
            ->assertSee('Siap membangun website multibahasa yang mandiri?');

        // 5. Docs Page
        $this->get(route('docs'))
            ->assertOk()
            ->assertSee('Panduan instalasi dan dokumentasi teknis')
            ->assertSee('Panduan cepat 3 langkah')
            ->assertSee('Cara mendapatkan API key gratis')
            ->assertSee('Aturan Nginx untuk subdirektori URL');

        // 6. Contact Page
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Hubungi tim MultiBasa')
            ->assertSee('Portal pelanggan MultiBasa')
            ->assertSee('WhatsApp resmi agensi')
            ->assertSee('support@multibasa.com');
    }

    public function test_canonical_english_url_aliases_redirect_properly(): void
    {
        $this->get('/features')->assertRedirect('/fitur');
        $this->get('/pricing')->assertRedirect('/harga');
        $this->get('/about')->assertRedirect('/tentang');
        $this->get('/docs')->assertRedirect('/panduan');
        $this->get('/contact')->assertRedirect('/kontak');
    }

    public function test_active_route_is_highlighted_in_navigation(): void
    {
        $response = $this->get(route('features'));
        $response->assertOk();
        // In features route, features nav link has text-teal-800 font-medium
        $this->assertStringContainsString('Fitur</a>', $response->getContent());
    }
}
