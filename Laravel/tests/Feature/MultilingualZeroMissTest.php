<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\LicenseIssuedMail;
use App\Mail\ManualTransferInstructionMail;
use App\Mail\ManualTransferRejectedMail;
use App\Mail\PasswordResetLinkMail;
use App\Mail\VerifyEmailAddressMail;
use App\Models\BankAccount;
use App\Models\Guide;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\NotificationService;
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
            'Download gratis',
            'Ringkasan Akun',
            'Belum memiliki akun portal',
            'Tim MultiBasa',
        ];

        foreach ($publicEnUrls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $html, "Raw translation key leaked on {$url}");
            $this->assertStringNotContainsString('&amp;amp;', $html, "Double-escaped entity detected on {$url}");
            $this->assertStringNotContainsString('&lt;code&gt;', $html, "Escaped <code> literal detected on {$url}");
            $htmlWithoutCodeTags = (string) preg_replace('/<code\b[^>]*>.*?<\/code>/is', '', $html);
            $this->assertStringNotContainsString('&lt;strong&gt;', $htmlWithoutCodeTags, "Escaped <strong> literal detected on {$url}");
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

        // Indonesian public URLs also must never leak raw translation keys or escaped HTML tags
        foreach (['/', '/fitur', '/harga', '/tentang', '/panduan', '/kontak', '/sitemap', '/login', '/register'] as $idUrl) {
            $html = $this->get($idUrl)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $html, "Raw translation key leaked on {$idUrl}");
            $htmlWithoutCodeTags = (string) preg_replace('/<code\b[^>]*>.*?<\/code>/is', '', $html);
            $this->assertStringNotContainsString('&lt;strong&gt;', $htmlWithoutCodeTags, "Escaped <strong> literal detected on {$idUrl}");
            $this->assertStringNotContainsString('&lt;code&gt;', $html, "Escaped <code> literal detected on {$idUrl}");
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

    public function test_english_admin_panel_all_pages_render_without_key_or_indonesian_leaks(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Global',
            'email' => 'admin-global@multibasa.test',
            'is_admin' => true,
        ]);
        $customer = User::factory()->create([
            'name' => 'Customer Target',
            'email' => 'customer-target@multibasa.test',
        ]);

        Guide::ensureBootstrapped();
        $guide = Guide::query()->firstOrFail();

        $contactMessage = \App\Models\ContactMessage::query()->create([
            'user_id' => $customer->id,
            'name' => 'Global Agency Prospect',
            'email' => 'prospect@globalagency.test',
            'category' => 'sales',
            'subject' => 'Enterprise Multi-Site Inquiry',
            'message' => 'Hello MultiBasa team, we would like to discuss enterprise deployment.',
            'locale' => 'en',
            'status' => \App\Models\ContactMessage::STATUS_UNREAD,
            'recipient_email' => 'support@multibasa.com',
            'mail_sent' => true,
        ]);

        // Seed an admin notification carrying structured i18n metadata
        app(NotificationService::class)->notifyAdmins(
            'user',
            'info',
            __('notifications.admin_new_user_title'),
            __('notifications.admin_new_user_desc', ['name' => $customer->name, 'email' => $customer->email]),
            lroute('admin.users'),
            __('notifications.admin_new_user_action'),
            [
                'user_id' => $customer->id,
                'i18n' => [
                    'title_key' => 'notifications.admin_new_user_title',
                    'desc_key' => 'notifications.admin_new_user_desc',
                    'desc_params' => ['name' => $customer->name, 'email' => $customer->email],
                    'action_key' => 'notifications.admin_new_user_action',
                    'route_name' => 'admin.users',
                ],
            ]
        );

        $rawKeyRegex = '/\b(?:nav|home|features|pricing|about|docs|contact|footer|checkout|order|auth|components|faq|js|admin|admin_core|admin_users|admin_messages|admin_settings|admin_guides|admin_seo|admin_flash|seo_svc|seo_analyzer|notifications|payment_err)\.[a-z0-9_]+\b|\bmail\.(?!yourdomain\b)[a-z0-9_]+\b/';

        $indonesianAdminLeaks = [
            'Dasbor Admin',
            'Ringkasan Sistem',
            'Order & Verifikasi',
            'Pesan Kontak',
            'Kotak Masuk Formulir Kontak',
            'Kelola Pengguna',
            'Pengaturan SMTP',
            'Manajemen Cache',
            'Daftar Panduan',
            'Kategori Panduan',
            'Semua Modul SEO',
            'Aturan Redirect',
            'Simpan Pengaturan',
            'Buat Kupon',
            'Rekening Bank',
            'Log Webhook',
            'Unggah Rilis',
        ];

        $enAdminUrls = [
            '/en/admin' => '/admin',
            '/en/admin/orders' => '/admin/orders',
            '/en/admin/messages' => '/admin/messages',
            '/en/admin/messages/'.$contactMessage->id => '/admin/messages/'.$contactMessage->id,
            '/en/admin/bank-accounts' => '/admin/bank-accounts',
            '/en/admin/licenses' => '/admin/licenses',
            '/en/admin/licenses?tab=free' => '/admin/licenses?tab=free',
            '/en/admin/releases' => '/admin/releases',
            '/en/admin/coupons' => '/admin/coupons',
            '/en/admin/webhooks' => '/admin/webhooks',
            '/en/admin/settings/smtp' => '/admin/settings/smtp',
            '/en/admin/settings/cache' => '/admin/settings/cache',
            '/en/admin/users' => '/admin/users',
            '/en/admin/users/create' => '/admin/users/create',
            '/en/admin/users/'.$customer->id.'/edit' => '/admin/users/'.$customer->id.'/edit',
            '/en/admin/guides' => '/admin/guides',
            '/en/admin/guides/create' => '/admin/guides/create',
            '/en/admin/guides/categories' => '/admin/guides/categories',
            '/en/admin/guides/'.$guide->id.'/edit' => '/admin/guides/'.$guide->id.'/edit',
            '/en/admin/seo' => '/admin/seo',
            '/en/admin/seo/meta' => '/admin/seo/meta',
            '/en/admin/seo/social' => '/admin/seo/social',
            '/en/admin/seo/scripts' => '/admin/seo/scripts',
            '/en/admin/seo/webmaster' => '/admin/seo/webmaster',
            '/en/admin/seo/schema' => '/admin/seo/schema',
            '/en/admin/seo/sitemap' => '/admin/seo/sitemap',
            '/en/admin/seo/robots' => '/admin/seo/robots',
            '/en/admin/seo/llms' => '/admin/seo/llms',
            '/en/admin/seo/links-images' => '/admin/seo/links-images',
            '/en/admin/seo/redirects' => '/admin/seo/redirects',
            '/en/admin/seo/bulk-editor' => '/admin/seo/bulk-editor',
            '/en/admin/seo/analyzer' => '/admin/seo/analyzer',
        ];

        foreach ($enAdminUrls as $enUrl => $idEquivalentPath) {
            $html = $this->actingAs($admin)->get($enUrl)->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en"', $html, "Expected lang=en on {$enUrl}");
            $this->assertStringContainsString('id="adminLocaleMenuBtn"', $html, "Missing locale switcher on {$enUrl}");
            $this->assertStringContainsString('id="adminNotificationBtn"', $html, "Missing notifications on {$enUrl}");
            $this->assertStringContainsString('id="adminUserMenuBtn"', $html, "Missing user menu on {$enUrl}");
            $this->assertStringNotContainsString('id="adminThemeToggleBtn"', $html, "Topbar must stay de-cluttered on {$enUrl}");
            $expectedSwitchIdHref = '/lang/id?redirect='.rawurlencode($idEquivalentPath);
            $this->assertStringContainsString($expectedSwitchIdHref, $html, "Locale switcher should link back to {$expectedSwitchIdHref} from {$enUrl}");
            $cleanHtml = (string) preg_replace('/data-sidebar-badge="[^"]+"|"sidebar_badges":\{(?:[^{}]|\{[^}]*\})*\}/s', '', $html);
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $cleanHtml, "Raw translation key leaked on {$enUrl}");
            $visibleHtml = (string) preg_replace('/<script\b[^>]*>.*?<\/script>|<textarea\b[^>]*>.*?<\/textarea>/is', '', $html);
            $this->assertStringNotContainsString('&amp;amp;', $visibleHtml, "Double-escaped entity detected on {$enUrl}");
            $this->assertDoesNotMatchRegularExpression('/(?<![a-z0-9_]):(?:version|domains|count|email|plan|order|code|domain|name|title|label|settings|guides)\b/', $visibleHtml, "Unreplaced placeholder detected on {$enUrl}");

            foreach ($indonesianAdminLeaks as $leak) {
                $this->assertStringNotContainsString($leak, $visibleHtml, "Indonesian leak '{$leak}' detected on {$enUrl}");
            }
        }

        // Indonesian admin routes also never leak raw translation keys and switch cleanly to /en/admin/*
        foreach (['/admin', '/admin/guides/'.$guide->id.'/edit', '/admin/seo/analyzer'] as $idAdminUrl) {
            $idHtml = $this->actingAs($admin)->get($idAdminUrl)->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="id"', $idHtml);
            $this->assertStringContainsString('/lang/en?redirect='.rawurlencode('/en'.$idAdminUrl), $idHtml);
            $idCleanHtml = (string) preg_replace('/data-sidebar-badge="[^"]+"|"sidebar_badges":\{(?:[^{}]|\{[^}]*\})*\}/s', '', $idHtml);
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $idCleanHtml, "Raw translation key leaked on {$idAdminUrl}");
        }

        // Dynamic Admin notification feed honors English locale & lroute URLs
        $notifJson = $this->actingAs($admin)
            ->getJson('/notifications/feed?audience=admin&locale=en')
            ->assertOk()
            ->json();

        $this->assertNotEmpty($notifJson['items']);
        $this->assertSame('New user registered', $notifJson['items'][0]['title']);
        $this->assertSame('Manage users', $notifJson['items'][0]['action_label']);
        $this->assertStringContainsString('/en/admin/users', (string) $notifJson['items'][0]['action_url']);
    }

    public function test_admin_login_switcher_and_post_redirects_preserve_english_locale(): void
    {
        $admin = User::factory()->create([
            'name' => 'English Admin',
            'email' => 'english-admin@multibasa.test',
            'password' => bcrypt('SecretPass123!'),
            'is_admin' => true,
        ]);

        // Logging in via /en/login routes admin straight to /en/admin
        $this->post('/en/login', [
            'email' => $admin->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('en.admin.index'));

        Guide::ensureBootstrapped();
        $guide = Guide::query()->firstOrFail();

        // Switching from parameterized /admin/guides/{id}/edit renders & follows exact switcher URL
        $editPageHtml = $this->actingAs($admin)
            ->get('/admin/guides/'.$guide->id.'/edit')
            ->assertOk()
            ->getContent();
        $expectedSwitchUrl = '/lang/en?redirect='.rawurlencode('/en/admin/guides/'.$guide->id.'/edit');
        $this->assertStringContainsString($expectedSwitchUrl, $editPageHtml);

        $this->actingAs($admin)
            ->get($expectedSwitchUrl)
            ->assertRedirect('/en/admin/guides/'.$guide->id.'/edit');

        // POST action inside /en/admin redirects back into /en/admin with English flash copy
        $couponRes = $this->actingAs($admin)
            ->post('/en/admin/coupons', [
                'code' => 'GLOBAL50',
                'discount_type' => 'percent',
                'discount_value' => 50,
            ]);
        $couponRes->assertRedirect();
        $couponRes->assertSessionHas('status', 'Promo coupon created successfully.');

        $seoRes = $this->actingAs($admin)
            ->post('/en/admin/seo/meta', [
                'meta_title' => 'Global Test Title',
            ]);
        $seoRes->assertRedirect(route('en.admin.seo.meta'));
        $seoRes->assertSessionHas('status', 'Meta Tags, Per-Page Overrides, Breadcrumbs & X-Robots-Tag settings saved.');
    }
}
