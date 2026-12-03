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

        $rawKeyRegex = '/\b(?:nav|home|features|pricing|about|docs|contact|footer|checkout|order|auth|components|faq|js|admin|admin_core|admin_users|admin_messages|admin_settings|admin_guides|admin_seo|admin_flash|admin_mcp|seo_svc|seo_analyzer|notifications|payment_err)\.[a-z0-9_]+\b|\bmail\.(?!yourdomain\b)[a-z0-9_]+\b/';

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
            '/en/admin/settings/mcp' => '/admin/settings/mcp',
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

    public function test_all_fifteen_global_languages_have_exact_key_parity_rtl_and_live_routes(): void
    {
        $supported = locale_manager()->supportedLocales();
        $this->assertSame(['id', 'en', 'ja', 'ar', 'es', 'zh', 'de', 'fr', 'pt', 'ko', 'hi', 'ru', 'it', 'tr', 'th'], $supported);

        $enMap = json_decode((string) file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);
        $enKeys = array_keys($enMap);

        foreach ($supported as $code) {
            $path = lang_path($code . '.json');
            $this->assertFileExists($path, "Missing language catalog lang/{$code}.json");
            $map = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $this->assertIsArray($map);
            $this->assertSame([], array_diff($enKeys, array_keys($map)), "Keys missing in {$code}.json");
            $this->assertSame([], array_diff(array_keys($map), $enKeys), "Extra unknown keys in {$code}.json");

            foreach ($enMap as $key => $enVal) {
                preg_match_all('/:[a-z_]+/', (string) $enVal, $ep);
                preg_match_all('/:[a-z_]+/', (string) $map[$key], $tp);
                $a = $ep[0];
                $b = $tp[0];
                sort($a);
                sort($b);
                $this->assertSame($a, $b, "Placeholder mismatch in {$code}.json on key [{$key}]");
            }
        }

        $rawKeyRegex = '/(?<!data-sidebar-badge=")\b(?:(?:nav|home|features|pricing|about|docs|contact|footer|checkout|order|auth|components|mail|faq|js)\.[a-z0-9_]+)\b/';

        foreach (['ja', 'ar', 'es', 'zh', 'de', 'fr', 'pt', 'ko', 'hi', 'ru', 'it', 'tr', 'th'] as $code) {
            $expectedDir = $code === 'ar' ? 'rtl' : 'ltr';
            $homeResp = $this->get('/' . $code)->assertOk();
            $homeHtml = $homeResp->getContent();
            $this->assertStringContainsString('<html lang="' . $code . '" dir="' . $expectedDir . '">', $homeHtml);
            $this->assertStringContainsString('hreflang="zh-Hans"', $homeHtml);
            $this->assertStringContainsString('hreflang="ar"', $homeHtml);
            $this->assertStringContainsString('hreflang="ja"', $homeHtml);
            $this->assertStringContainsString('hreflang="hi"', $homeHtml);
            $this->assertStringContainsString('hreflang="th"', $homeHtml);
            $this->assertStringNotContainsString('lang="ar"' . "\n" . '                   dir="rtl"', $homeHtml);
            $this->assertDoesNotMatchRegularExpression($rawKeyRegex, $homeHtml, "Raw translation key leaked on /{$code}");

            $featuresPath = locale_manager()->route('features', [], $code, false);
            $pricingPath = locale_manager()->route('pricing', [], $code, false);
            $aboutPath = locale_manager()->route('about', [], $code, false);
            $docsPath = locale_manager()->route('docs', [], $code, false);
            $contactPath = locale_manager()->route('contact', [], $code, false);

            // Confirm permalink is genuinely translated (not left as English slug)
            $this->assertNotSame('/' . $code . '/features', $featuresPath, "Features permalink not translated for {$code}");
            $this->assertNotSame('/' . $code . '/pricing', $pricingPath, "Pricing permalink not translated for {$code}");

            $this->get($featuresPath)->assertOk();
            $this->get($pricingPath)->assertOk()->assertSee('$0', false)->assertSee('$19', false);
            $this->get($aboutPath)->assertOk();
            $this->get($docsPath)->assertOk();
            $this->get($contactPath)->assertOk();

            // Confirm 301 redirect from English fallback slug -> localized permalink
            $this->get('/' . $code . '/features')->assertRedirect($featuresPath);
            $this->get('/' . $code . '/pricing')->assertRedirect($pricingPath);

            $switch = $this->get('/lang/' . $code . '?redirect=' . rawurlencode($pricingPath));
            $switch->assertRedirect($pricingPath);
        }
    }

    public function test_admin_and_portal_support_all_fifteen_languages_rtl_and_cookie_auto_sync(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);
        $customer = User::factory()->create([
            'is_admin' => false,
            'email_verified_at' => now(),
        ]);

        $this->assertSame(
            locale_manager()->supportedLocales(),
            locale_manager()->adminLocales(),
            'Admin panel must support all 15 storefront languages'
        );

        $enMap = json_decode((string) file_get_contents(lang_path('en.json')), true, 512, JSON_THROW_ON_ERROR);

        foreach (['ja', 'ar', 'es', 'zh', 'de', 'fr', 'pt', 'ko', 'hi', 'ru', 'it', 'tr', 'th'] as $code) {
            $expectedDir = $code === 'ar' ? 'rtl' : 'ltr';
            $locMap = json_decode((string) file_get_contents(lang_path($code . '.json')), true, 512, JSON_THROW_ON_ERROR);

            // Admin translations must be natively translated (not left as English fallback)
            $this->assertNotSame(
                $enMap['admin.nav_orders'],
                $locMap['admin.nav_orders'],
                "Admin key [admin.nav_orders] must be natively translated in {$code}.json"
            );
            $this->assertNotSame(
                $enMap['admin_dash.heading'],
                $locMap['admin_dash.heading'],
                "Admin key [admin_dash.heading] must be natively translated in {$code}.json"
            );

            // Customer Portal renders in all 15 languages with correct dir and 15-language switcher
            $portalResp = $this->actingAs($customer)
                ->get('/' . $code . '/dashboard')
                ->assertOk();
            $portalHtml = $portalResp->getContent();
            $this->assertStringContainsString('<html lang="' . $code . '" dir="' . $expectedDir . '"', $portalHtml);
            $this->assertStringContainsString('data-mlbs-locale-link="ja"', $portalHtml);
            $this->assertStringContainsString('data-mlbs-locale-link="hi"', $portalHtml);

            // Admin Panel renders in all 15 languages with correct dir, native copy, and 15-language switcher
            $adminResp = $this->actingAs($admin)
                ->get('/' . $code . '/admin')
                ->assertOk();
            $adminHtml = $adminResp->getContent();
            $this->assertStringContainsString('<html lang="' . $code . '" dir="' . $expectedDir . '"', $adminHtml);
            $this->assertStringContainsString('data-mlbs-locale-link="ja"', $adminHtml);
            $this->assertStringContainsString('data-mlbs-locale-link="hi"', $adminHtml);
            $this->assertStringContainsString('/' . $code . '/admin/orders', $adminHtml);
            $this->assertStringContainsString(e($locMap['admin.nav_orders']), $adminHtml);

            // Cookie auto-sync: visiting unprefixed /dashboard or /admin with saved mlbs_web_lang cookie auto-redirects
            $browserHeaders = ['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36'];
            $this->actingAs($customer)
                ->withCookie('mlbs_web_lang', $code)
                ->get('/dashboard/licenses', $browserHeaders)
                ->assertRedirect('/' . $code . '/dashboard/licenses');

            $this->actingAs($admin)
                ->withCookie('mlbs_web_lang', $code)
                ->get('/admin/orders?status=pending', $browserHeaders)
                ->assertRedirect('/' . $code . '/admin/orders?status=pending');
        }

        // Explicit 'id' cookie stays on unprefixed Indonesian routes cleanly
        $browserHeaders = ['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36'];
        $this->actingAs($admin)
            ->withCookie('mlbs_web_lang', 'id')
            ->get('/admin', $browserHeaders)
            ->assertOk();
        $this->actingAs($customer)
            ->withCookie('mlbs_web_lang', 'id')
            ->get('/dashboard', $browserHeaders)
            ->assertOk();
    }

    public function test_international_seo_compliance_canonical_hreflang_schema_sitemaps_and_duplicate_shield(): void
    {
        // 1. Googlebot never gets auto-redirected on root '/' even with Japanese Accept-Language
        $this->get('/', [
            'User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
            'Accept-Language' => 'ja,en;q=0.8',
        ])->assertOk()
            ->assertHeader('Content-Language', 'id-ID')
            ->assertSee('hreflang="ja"', false)
            ->assertSee('hreflang="zh-Hans"', false)
            ->assertSee('hreflang="x-default"', false);

        // 2. Japanese homepage & subpages have unique meta descriptions, localized JSON-LD Schema, and Content-Language
        $jaHome = $this->get('/ja')->assertOk()->assertHeader('Content-Language', 'ja-JP');
        $jaHomeHtml = $jaHome->getContent();
        $this->assertStringContainsString('"inLanguage":"ja-JP"', $jaHomeHtml);
        $this->assertStringContainsString('"priceCurrency":"USD"', $jaHomeHtml);
        $this->assertStringNotContainsString('"inLanguage":"id-ID"', $jaHomeHtml);
        $this->assertStringNotContainsString('<meta name="keywords"', $jaHomeHtml);

        $jaPricingPath = locale_manager()->route('pricing', [], 'ja', false);
        $jaFeaturesPath = locale_manager()->route('features', [], 'ja', false);
        $jaHomeDesc = preg_match('/<meta name="description" content="([^"]+)"/', $jaHomeHtml, $m1) ? $m1[1] : '';
        $jaPricingHtml = $this->get($jaPricingPath)->assertOk()->getContent();
        $jaFeaturesHtml = $this->get($jaFeaturesPath)->assertOk()->getContent();
        $jaPricingDesc = preg_match('/<meta name="description" content="([^"]+)"/', $jaPricingHtml, $m2) ? $m2[1] : '';
        $jaFeaturesDesc = preg_match('/<meta name="description" content="([^"]+)"/', $jaFeaturesHtml, $m3) ? $m3[1] : '';
        $this->assertNotSame('', $jaHomeDesc);
        $this->assertNotSame($jaHomeDesc, $jaPricingDesc, 'Japanese pricing must have a unique meta description');
        $this->assertNotSame($jaHomeDesc, $jaFeaturesDesc, 'Japanese features must have a unique meta description');
        $this->assertNotSame($jaPricingDesc, $jaFeaturesDesc);

        // 3. Duplicate-content shield on untranslated English-fallback guide (/ja/ガイド/installation-quickstart)
        $jaFallbackGuidePath = locale_manager()->route('docs.show', ['slug' => 'installation-quickstart'], 'ja', false);
        $jaGuideHtml = $this->get($jaFallbackGuidePath)->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $jaGuideHtml);
        $this->assertStringContainsString('<link rel="canonical" href="', $jaGuideHtml);
        $this->assertStringContainsString('/en/docs/installation-quickstart">', $jaGuideHtml);
        $this->assertStringNotContainsString('<link rel="alternate" hreflang="ja"', $jaGuideHtml, 'Fallback English guide must not emit fake <link rel="alternate" hreflang="ja">');

        // 4. XML Sitemaps, Video Sitemap, RSS Feed, and HTML Sitemap reflect 10-language localized permalinks & reciprocity
        $pageSitemap = $this->get('/page-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('hreflang="ja" href="', $pageSitemap);
        $this->assertStringContainsString($jaPricingPath, $pageSitemap);
        $this->assertStringContainsString('hreflang="zh-Hans"', $pageSitemap);

        $videoSitemap = $this->get('/video-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/ja</loc>', $videoSitemap);
        $this->assertStringContainsString('/ar</loc>', $videoSitemap);

        $jaFeed = $this->get('/ja/feed.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<language>ja-JP</language>', $jaFeed);

        $jaHtmlSitemapPath = locale_manager()->route('seo.html-sitemap', [], 'ja', false);
        $jaHtmlSitemap = $this->get($jaHtmlSitemapPath)->assertOk()->getContent();
        $this->assertStringContainsString($jaPricingPath, $jaHtmlSitemap);
        $this->assertStringContainsString($jaFeaturesPath, $jaHtmlSitemap);

        // 5. Arabic RTL Content-Language & localized schema
        $arHome = $this->get('/ar')->assertOk()->assertHeader('Content-Language', 'ar-SA');
        $this->assertStringContainsString('"inLanguage":"ar-SA"', $arHome->getContent());
    }

    public function test_xml_and_html_sitemaps_auto_update_on_guide_create_update_translation_draft_and_delete(): void
    {
        // 1. Create a newly published Guide with a native Japanese translation
        $guide = Guide::query()->create([
            'title' => 'Panduan Auto Sitemap Baru',
            'slug' => 'panduan-auto-sitemap-baru',
            'excerpt' => 'Ringkasan uji auto sitemap XML dan HTML.',
            'content_html' => '<p>Konten panduan uji auto sitemap secara real-time.</p>',
            'status' => Guide::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        \App\Models\GuideTranslation::query()->create([
            'guide_id' => $guide->id,
            'locale' => 'ja',
            'title' => '自動サイトマップ更新ガイド',
            'slug' => 'auto-sitemap-guide-ja',
            'excerpt' => 'XMLおよびHTMLサイトマップの自動更新テスト。',
            'content_html' => '<p>新しいガイドを公開すると自動的にサイトマップに追加されます。</p>',
        ]);

        $jaGuidePath = locale_manager()->route('docs.show', ['slug' => 'auto-sitemap-guide-ja'], 'ja', false);
        $jaHtmlSitemapPath = locale_manager()->route('seo.html-sitemap', [], 'ja', false);

        // Immediately visible in XML Sitemap (/guide-sitemap.xml) with reciprocal hreflang
        $xml = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/panduan/panduan-auto-sitemap-baru</loc>', $xml);
        $this->assertStringContainsString($jaGuidePath . '</loc>', $xml);
        $this->assertStringContainsString('hreflang="ja" href="', $xml);

        // Immediately visible in HTML Sitemap (both /sitemap and /ja/サイトマップ)
        $this->get('/sitemap')->assertOk()
            ->assertSee('Panduan Auto Sitemap Baru', false)
            ->assertSee('/panduan/panduan-auto-sitemap-baru', false);
        $this->get($jaHtmlSitemapPath)->assertOk()
            ->assertSee('自動サイトマップ更新ガイド', false)
            ->assertSee(rawurldecode($jaGuidePath), false);

        // 2. Updating guide title & slug immediately reflects across XML and HTML sitemaps
        $guide->update([
            'title' => 'Panduan Auto Sitemap Diperbarui',
            'slug' => 'panduan-auto-sitemap-diperbarui',
        ]);

        $xmlAfterUpdate = $this->get('/guide-sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/panduan/panduan-auto-sitemap-diperbarui</loc>', $xmlAfterUpdate);
        $this->assertStringNotContainsString('/panduan/panduan-auto-sitemap-baru</loc>', $xmlAfterUpdate);
        $this->get('/sitemap')->assertOk()
            ->assertSee('Panduan Auto Sitemap Diperbarui', false)
            ->assertDontSee('Panduan Auto Sitemap Baru', false);

        // 3. Switching to Draft immediately removes it from both XML and HTML sitemaps
        $guide->update(['status' => Guide::STATUS_DRAFT]);
        $this->assertStringNotContainsString('/panduan/panduan-auto-sitemap-diperbarui</loc>', $this->get('/guide-sitemap.xml')->assertOk()->getContent());
        $this->get('/sitemap')->assertOk()->assertDontSee('Panduan Auto Sitemap Diperbarui', false);

        // 4. Publishing again and soft-deleting (Trash) removes it cleanly
        $guide->update(['status' => Guide::STATUS_PUBLISHED]);
        $this->assertStringContainsString('/panduan/panduan-auto-sitemap-diperbarui</loc>', $this->get('/guide-sitemap.xml')->assertOk()->getContent());

        $guide->delete();
        $this->assertStringNotContainsString('/panduan/panduan-auto-sitemap-diperbarui</loc>', $this->get('/guide-sitemap.xml')->assertOk()->getContent());
        $this->get('/sitemap')->assertOk()->assertDontSee('Panduan Auto Sitemap Diperbarui', false);
    }
}
