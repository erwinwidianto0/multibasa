<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\PasswordResetLinkMail;
use App\Models\BankAccount;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PluginRelease;
use App\Models\User;
use App\Models\WebhookLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BacklogCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_housekeeping_command_expires_stale_orders_and_licenses(): void
    {
        $user = User::factory()->create();
        $plan = Plan::query()->where('slug', 'personal')->firstOrFail();

        $staleOrder = Order::query()->create([
            'order_number' => 'MB-STALE-000001',
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'amount_idr' => 199000,
            'payable_amount_idr' => 199123,
            'unique_code' => 123,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->subHour(),
        ]);

        $staleLicense = License::query()->create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'license_key' => 'MLBS-STAL-1111-2222-3333',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => now()->subMinute(),
        ]);

        (new \App\Console\Commands\HousekeepingCommand())->handle();

        $this->assertSame(Order::STATUS_EXPIRED, $staleOrder->fresh()->status);
        $this->assertSame(License::STATUS_EXPIRED, $staleLicense->fresh()->status);
    }

    public function test_forgot_reset_and_authenticated_change_password_flows(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'pembeli@tokotest.id',
            'password' => Hash::make('TempPass123!'),
        ]);

        // 1. Request password reset link -> sends PasswordResetLinkMail synchronously
        $this->post(route('password.email'), ['email' => 'pembeli@tokotest.id'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $resetUrl = '';
        Mail::assertSent(PasswordResetLinkMail::class, function (PasswordResetLinkMail $mail) use (&$resetUrl): bool {
            $resetUrl = $mail->resetUrl;

            return true;
        });

        $parts = parse_url($resetUrl);
        $pathSegments = explode('/', trim((string) ($parts['path'] ?? ''), '/'));
        $plainToken = end($pathSegments);
        $this->assertNotEmpty($plainToken);

        // 2. Submit new password with valid token
        $this->post(route('password.update'), [
            'token' => $plainToken,
            'email' => 'pembeli@tokotest.id',
            'password' => 'NewSecurePass99!',
            'password_confirmation' => 'NewSecurePass99!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass99!', (string) $user->fresh()->password));
        $this->assertNull(DB::table('password_reset_tokens')->where('email', 'pembeli@tokotest.id')->first());

        // 3. Authenticated password change from Customer Portal
        $this->actingAs($user->fresh())
            ->post(route('portal.password.update'), [
                'current_password' => 'NewSecurePass99!',
                'password' => 'PortalChanged88!',
                'password_confirmation' => 'PortalChanged88!',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('PortalChanged88!', (string) $user->fresh()->password));
    }

    public function test_in_place_license_renewal_and_prorated_tier_upgrade_preserve_license_key(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $bank = BankAccount::query()->firstOrFail();
        $personal = Plan::query()->where('slug', 'personal')->firstOrFail();
        $business = Plan::query()->where('slug', 'business')->firstOrFail();

        $baseExpiry = now()->addDays(180);
        $license = License::query()->create([
            'user_id' => $owner->id,
            'plan_id' => $personal->id,
            'license_key' => 'MLBS-KEEP-SAME-KEY9-9999',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => $baseExpiry,
        ]);

        // 1. Place Upgrade order (Personal -> Business) from Portal -> prorated credit applied!
        $this->actingAs($owner)
            ->get(route('portal.licenses.upgrade', ['license' => $license->id, 'plan' => $business->slug]))
            ->assertOk()
            ->assertSee('MLBS-KEEP-SAME-KEY9-9999');

        $this->actingAs($owner)
            ->post(route('portal.licenses.checkout', ['license' => $license->id]), [
                'action_type' => Order::TYPE_UPGRADE,
                'plan_slug' => $business->slug,
                'gateway' => Order::GATEWAY_MANUAL_BANK,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        $upgradeOrder = Order::query()->where('target_license_id', $license->id)->where('order_type', Order::TYPE_UPGRADE)->firstOrFail();
        $this->assertLessThan((int) $business->price_idr, (int) $upgradeOrder->amount_idr);

        $this->actingAs($admin)->post(route('admin.orders.approve', ['order' => $upgradeOrder->id]))->assertRedirect();

        $license->refresh();
        $this->assertSame('MLBS-KEEP-SAME-KEY9-9999', $license->license_key);
        $this->assertSame((int) $business->id, (int) $license->plan_id);
        $this->assertSame(5, (int) $license->max_activations);

        // 2. Place Renewal order (+1 Year) -> extends expires_at in-place on the SAME key!
        $beforeRenewTs = (int) $license->expires_at?->getTimestamp();

        $this->actingAs($owner)
            ->post(route('portal.licenses.checkout', ['license' => $license->id]), [
                'action_type' => Order::TYPE_RENEWAL,
                'plan_slug' => $business->slug,
                'gateway' => Order::GATEWAY_MANUAL_BANK,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        $renewOrder = Order::query()->where('target_license_id', $license->id)->where('order_type', Order::TYPE_RENEWAL)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.orders.approve', ['order' => $renewOrder->id]))->assertRedirect();

        $license->refresh();
        $this->assertSame('MLBS-KEEP-SAME-KEY9-9999', $license->license_key);
        $this->assertGreaterThan($beforeRenewTs + (360 * 86400), (int) $license->expires_at?->getTimestamp());
        $this->assertSame(1, License::query()->where('user_id', $owner->id)->count());

        // 3. Upgrade Business -> Agency (Unlimited & Lifetime) converts existing license in-place to Lifetime (expires_at = null, max_activations = 0)
        $agency = Plan::query()->where('slug', 'agency')->firstOrFail();
        $this->assertTrue($agency->isLifetime());
        $this->assertTrue($agency->isUnlimited());

        $this->actingAs($owner)
            ->post(route('portal.licenses.checkout', ['license' => $license->id]), [
                'action_type' => Order::TYPE_UPGRADE,
                'plan_slug' => $agency->slug,
                'gateway' => Order::GATEWAY_MANUAL_BANK,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        $agencyUpgradeOrder = Order::query()
            ->where('target_license_id', $license->id)
            ->where('plan_id', $agency->id)
            ->where('order_type', Order::TYPE_UPGRADE)
            ->firstOrFail();

        $this->actingAs($admin)->post(route('admin.orders.approve', ['order' => $agencyUpgradeOrder->id]))->assertRedirect();

        $license->refresh();
        $this->assertSame('MLBS-KEEP-SAME-KEY9-9999', $license->license_key);
        $this->assertSame((int) $agency->id, (int) $license->plan_id);
        $this->assertSame(0, (int) $license->max_activations);
        $this->assertNull($license->expires_at);
        $this->assertTrue($license->isUsable());

        // 4. Lifetime license cannot be renewed
        $this->actingAs($owner)
            ->get(route('portal.licenses.renew', ['license' => $license->id]))
            ->assertStatus(422);
    }

    public function test_admin_license_search_update_release_controls_and_webhook_viewer(): void
    {
        Storage::fake('releases');
        Storage::disk('releases')->put('multibasa-pro/multibasa-pro-1.2.0.zip', 'zip-bytes');

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $owner = User::factory()->create(['email' => 'cari-saya@agensi.id']);
        $plan = Plan::query()->where('slug', 'personal')->firstOrFail();

        $lic = License::query()->create([
            'user_id' => $owner->id,
            'plan_id' => $plan->id,
            'license_key' => 'MLBS-FIND-ME00-1234-5678',
            'status' => License::STATUS_ACTIVE,
            'max_activations' => 1,
            'expires_at' => now()->addMonth(),
        ]);

        // 1. Search by customer email & update quota/expiry
        $this->actingAs($admin)
            ->get(route('admin.licenses', ['q' => 'cari-saya@agensi.id']))
            ->assertOk()
            ->assertSee('MLBS-FIND-ME00-1234-5678');

        $this->actingAs($admin)
            ->post(route('admin.licenses.update', ['license' => $lic->id]), [
                'max_activations' => 10,
                'expires_at' => '2029-12-31',
            ])
            ->assertRedirect();

        $this->assertSame(10, (int) $lic->fresh()->max_activations);
        $this->assertSame('2029-12-31', $lic->fresh()->expires_at?->format('Y-m-d'));

        // 2. Toggle & delete release
        $rel = PluginRelease::query()->create([
            'plugin_slug' => 'multibasa-pro',
            'version' => '1.2.0',
            'zip_path' => 'multibasa-pro/multibasa-pro-1.2.0.zip',
            'sha256' => str_repeat('a', 64),
            'requires_wp' => '6.4',
            'tested_up_to' => '6.8',
            'requires_php' => '8.0',
            'changelog_html' => '<p>Test</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.releases.toggle', ['release' => $rel->id]))->assertRedirect();
        $this->assertFalse((bool) $rel->fresh()->is_published);

        $this->actingAs($admin)->delete(route('admin.releases.delete', ['release' => $rel->id]))->assertRedirect();
        Storage::disk('releases')->assertMissing('multibasa-pro/multibasa-pro-1.2.0.zip');
        $this->assertDatabaseMissing('plugin_releases', ['id' => $rel->id]);

        // 3. Webhook JSON payload viewer & WhatsApp helper link
        WebhookLog::query()->create([
            'gateway' => 'midtrans',
            'event_id' => 'EVT-JSON-01',
            'signature_valid' => true,
            'payload' => '{"order_id":"MB-TEST-JSON","transaction_status":"settlement"}',
            'processed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(lroute('admin.webhooks', [], 'id'))
            ->assertOk()
            ->assertSee('Lihat Payload JSON')
            ->assertSee('MB-TEST-JSON');

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('wa.me/');
    }
}
