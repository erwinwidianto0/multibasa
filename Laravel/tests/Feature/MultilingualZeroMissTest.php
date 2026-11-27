<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\LicenseIssuedMail;
use App\Mail\ManualTransferInstructionMail;
use App\Mail\ManualTransferRejectedMail;
use App\Mail\PasswordResetLinkMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\BankAccount;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultilingualZeroMissTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::flushCache();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_json_language_files_have_exact_key_coverage_and_placeholder_parity(): void
    {
        $idMap = json_decode((string) file_get_contents(lang_path('id.json')), true, 512, JSON_THROW_ON_ERROR);
        $enMap = json_decode((string) file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($idMap);
        $this->assertIsArray($enMap);

        $idKeys = array_keys($idMap);
        $enKeys = array_keys($enMap);
        $this->assertSame([], array_diff($idKeys, $enKeys), 'Keys missing in en.json');
        $this->assertSame([], array_diff($enKeys, $idKeys), 'Keys missing in id.json');

        // Scan every __('...') call across app/ and resources/views/
        $usedKeys = [];
        $dirs = [app_path(), resource_path('views')];
        foreach ($dirs as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if ($file->isDir() || $file->getExtension() !== 'php') {
                    continue;
                }
                $contents = (string) file_get_contents($file->getPathname());
                if (preg_match_all("/__\(\s*['\"]([a-zA-Z0-9_.\-]+)['\"]/s", $contents, $matches)) {
                    foreach ($matches[1] as $key) {
                        $usedKeys[$key] = true;
                    }
                }
            }
        }

        $concreteUsedKeys = array_filter(
            array_keys($usedKeys),
            static fn (string $k): bool => ! str_ends_with($k, '_') && ! str_ends_with($k, '.')
        );

        $this->assertSame([], array_diff($concreteUsedKeys, $idKeys), 'Used keys missing from id.json');
        $this->assertSame([], array_diff($concreteUsedKeys, $enKeys), 'Used keys missing from en.json');

        // Placeholder parity (:param) across id.json & en.json
        foreach ($idMap as $key => $idValue) {
            $enValue = $enMap[$key];
            preg_match_all('/:[a-z_]+/', (string) $idValue, $idParams);
            preg_match_all('/:[a-z_]+/', (string) $enValue, $enParams);
            $a = $idParams[0];
            $b = $enParams[0];
            sort($a);
            sort($b);
            $this->assertSame($a, $b, "Placeholder mismatch on translation key [{$key}]");
        }
    }

    public function test_no_untranslated_key_leaks_and_zero_indonesian_leakage_across_english_routes(): void
    {
        $user = User::factory()->create(['name' => 'English Customer']);
        $plan = Plan::query()->where('slug', 'business')->firstOrFail();
        $bank = BankAccount::query()->firstOrFail();

        $order = Order::query()->create([
            'order_number' => 'ORD-EN-LEAK-1',
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'order_type' => 'new',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'bank_account_id' => $bank->id,
            'amount_idr' => 499000,
            'discount_idr' => 0,
            'unique_code' => 234,
            'payable_amount_idr' => 499234,
            'status' => 'pending',
        ]);

        $rawKeyRegex = '/(?<!data-sidebar-badge=")\b(?:(?:nav|home|features|pricing|about|docs|contact|footer|checkout|order|auth|components|mail|faq|js)\.[a-z0-9_]+|portal\.(?!licenses"|domains"|orders"|security")[a-z0-9_]+|sitemap\.(?!xml\b|xsl\b)[a-z0-9_]+)\b/';

        $publicEnUrls = [
            '/en',
            '/en/about',
            '/en/features',
            '/en/pricing',
            '/en/docs',
            '/en/docs/installation-quickstart',
            '/en/contact',
            '/en/sitemap',
            '/en/login',
            '/en/register',
            '/en/forgot-password',
            '/en/checkout/business',
            '/en/orders/' . $order->order_number,
        ];

        $indonesianLeakSignatures = [
            'Beranda',
            'Masuk ke portal',
            'Semua Hak Cipta',
            'Peta Situs Lengkap',
            'Paket Lisensi',
            'Beli lisensi baru',
            'Download plugin gratis',
            'Ringkasan Akun',
            'Belum memiliki akun portal',
        ];

        foreach ($publicEnUrls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $html, "Raw translation key leaked on {$url}");
            $this->assertStringNotContainsString('&amp;amp;', $html, "Double-escaped entity detected on {$url}");
            $this->assertStringNotContainsString('&lt;code&gt;', $html, "Escaped <code> literal detected on {$url}");
            $visibleHtml = (string) preg_replace('/<script>window\.__mlbsI18n\s*=.*?<\/script>/s', '', $html);
            $this->assertDoesNotMatchRegularExpression('/(?<![a-z0-9_]):(?:version|domains|count|email|plan|order)\b/', $visibleHtml, "Unreplaced placeholder detected on {$url}");

            foreach ($indonesianLeakSignatures as $idPhrase) {
                $this->assertStringNotContainsString($idPhrase, $html, "Indonesian leak '{$idPhrase}' detected on English URL {$url}");
            }
        }

        // Portal EN routes
        $portalEnUrls = [
            '/en/dashboard',
            '/en/dashboard/licenses',
            '/en/dashboard/domains',
            '/en/dashboard/orders',
            '/en/dashboard/security',
        ];

        foreach ($portalEnUrls as $url) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $html, "Raw translation key leaked on {$url}");
            $this->assertStringContainsString('<html lang="en"', $html);
        }

        auth('web')->logout();

        // Indonesian public URLs also must never leak raw translation keys
        foreach (['/', '/fitur', '/harga', '/tentang', '/panduan', '/kontak', '/sitemap', '/login', '/register'] as $idUrl) {
            $html = $this->get($idUrl)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $html, "Raw translation key leaked on {$idUrl}");
            $this->assertStringContainsString('<html lang="id"', $html);
        }
    }

    public function test_english_pricing_checkout_and_order_display_usd_with_idr_settlement_notice(): void
    {
        $enPricing = $this->get('/en/pricing')->assertOk();
        $enPricing->assertSee('$19', false)
            ->assertSee('$49', false)
            ->assertSee('$99', false);

        $enCheckout = $this->get('/en/checkout/business')->assertOk();
        $enCheckout->assertSee('$49', false)
            ->assertSee('Indonesian Rupiah (IDR)', false);

        $bank = BankAccount::query()->where('is_active', true)->firstOrFail();

        $postRes = $this->post('/en/checkout/business', [
            'customer_name' => 'Alice International',
            'customer_email' => 'alice@globalagency.com',
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'bank_account_id' => $bank->id,
        ]);

        $order = Order::query()->where('customer_email', 'alice@globalagency.com')->firstOrFail();
        $postRes->assertRedirect(route('en.orders.show', ['orderNumber' => $order->order_number]));

        $orderHtml = $this->get('/en/orders/' . $order->order_number)->assertOk()->getContent();
        $this->assertStringContainsString('Settled in IDR', $orderHtml);
        $this->assertStringContainsString('Manual Bank Transfer', $orderHtml);
    }

    public function test_english_auth_portal_validation_and_mailables_operate_cleanly_in_english(): void
    {
        // Guest visiting /en/dashboard redirects cleanly to /en/login (NOT /login)
        $this->get('/en/dashboard')->assertRedirect(route('en.login'));

        // English validation error uses lang/en/validation.php
        $regRes = $this->from('/en/register')->post('/en/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $regRes->assertRedirect('/en/register');
        $regRes->assertSessionHasErrors(['name', 'email', 'password']);

        // Verify all 5 localized Mailables render in both English & Indonesian cleanly
        $user = User::factory()->create(['name' => 'Alex Doe', 'email' => 'alex@example.test']);
        $plan = Plan::query()->where('slug', 'business')->firstOrFail();
        $bank = BankAccount::query()->firstOrFail();
        $order = Order::query()->create([
            'order_number' => 'ORD-MAIL-001',
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'order_type' => 'new',
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'bank_account_id' => $bank->id,
            'amount_idr' => 499000,
            'discount_idr' => 0,
            'unique_code' => 111,
            'payable_amount_idr' => 499111,
            'rejection_reason' => 'Receipt blurry',
            'status' => 'paid',
        ]);
        $order->load('bankAccount', 'plan');
        $license = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'order_id' => $order->id,
            'license_key' => 'MLBS-TEST-0000-1111-2222',
            'status' => 'active',
            'max_activations' => 5,
            'expires_at' => now()->addYear(),
        ]);

        app()->setLocale('en');
        $this->assertStringContainsString('Verify Your Email Address', (new VerifyEmailAddressMail('Alex Doe', 'https://multibasa.com/verify'))->render());
        $this->assertStringContainsString('Password Reset Request', (new PasswordResetLinkMail('Alex Doe', 'https://multibasa.com/reset'))->render());
        $this->assertStringContainsString('Your MultiBasa Pro License Is Ready', (new LicenseIssuedMail($order, $license, 'TempPass123!'))->render());
        $this->assertStringContainsString('Complete Your Order Bank Transfer', (new ManualTransferInstructionMail($order))->render());
        $this->assertStringContainsString('Payment Proof Needs Re-Upload', (new ManualTransferRejectedMail($order))->render());

        app()->setLocale('id');
        $this->assertStringContainsString('Verifikasi Alamat Email Anda', (new VerifyEmailAddressMail('Alex Doe', 'https://multibasa.com/verify'))->render());
    }
}
