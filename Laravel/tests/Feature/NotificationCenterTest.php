<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\BankAccount;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\ManualBankTransferService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_checkout_proof_approve_and_reject_trigger_admin_and_customer_notifications_and_badges(): void
    {
        Mail::fake();
        Storage::fake('payment_proofs');

        $admin = User::factory()->create(['is_admin' => true, 'email' => 'admin@notif.test']);
        $customer = User::factory()->create(['is_admin' => false, 'email' => 'buyer@notif.test']);
        $plan = Plan::query()->where('slug', 'business')->firstOrFail();
        $bank = BankAccount::query()->create([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'PT MultiBasa',
            'is_active' => true,
        ]);

        // 1. Authenticated customer places a manual bank transfer order
        $this->actingAs($customer)
            ->post(route('checkout.store', ['plan' => $plan->slug]), [
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'gateway' => Order::GATEWAY_MANUAL_BANK,
                'bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        $order = Order::query()->latest('id')->firstOrFail();

        // Admin receives order notification & pending badge
        $adminFeed = $this->actingAs($admin)
            ->getJson(route('notifications.feed', ['audience' => 'admin']))
            ->assertOk()
            ->json();

        $this->assertGreaterThanOrEqual(1, $adminFeed['unread_count']);
        $this->assertSame(1, $adminFeed['sidebar_badges']['admin.orders']['count']);
        $this->assertSame('neutral', $adminFeed['sidebar_badges']['admin.orders']['tone']);
        $this->assertStringContainsString($order->order_number, $adminFeed['items'][0]['title']);

        // 2. Customer uploads payment proof -> badge tone turns warning
        $this->actingAs($customer)
            ->post(route('orders.upload-proof', ['orderNumber' => $order->order_number]), [
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertRedirect();

        $adminFeedAfterProof = $this->actingAs($admin)
            ->getJson(route('notifications.feed', ['audience' => 'admin']))
            ->assertOk()
            ->json();

        $this->assertSame(1, $adminFeedAfterProof['sidebar_badges']['admin.orders']['count']);
        $this->assertSame('warning', $adminFeedAfterProof['sidebar_badges']['admin.orders']['tone']);

        // 3. Reject triggers warning notification for customer
        app(ManualBankTransferService::class)->reject($order->fresh(), $admin, 'Nominal tidak sesuai');

        $customerFeedAfterReject = $this->actingAs($customer)
            ->getJson(route('notifications.feed', ['audience' => 'customer']))
            ->assertOk()
            ->json();

        $this->assertSame(1, $customerFeedAfterReject['sidebar_badges']['portal.orders']['count']);
        $this->assertSame('warning', $customerFeedAfterReject['sidebar_badges']['portal.orders']['tone']);

        // 4. Approve fulfills license & notifies customer on portal.licenses
        app(ManualBankTransferService::class)->approve($order->fresh(), $admin);

        $customerFeedAfterApprove = $this->actingAs($customer)
            ->getJson(route('notifications.feed', ['audience' => 'customer']))
            ->assertOk()
            ->json();

        $this->assertSame(0, $customerFeedAfterApprove['sidebar_badges']['portal.orders']['count']);
        $this->assertSame(1, $customerFeedAfterApprove['sidebar_badges']['portal.licenses']['count']);
        $this->assertSame('accent', $customerFeedAfterApprove['sidebar_badges']['portal.licenses']['tone']);
    }

    public function test_invalid_midtrans_webhook_notifies_admin_and_populates_webhook_badge(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => 'MB-UNKNOWN-999',
            'status_code' => '200',
            'gross_amount' => '499000.00',
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertStatus(403);

        $feed = $this->actingAs($admin)
            ->getJson(route('notifications.feed', ['audience' => 'admin']))
            ->assertOk()
            ->json();

        $this->assertSame(1, $feed['sidebar_badges']['admin.webhooks']['count']);
        $this->assertSame('warning', $feed['sidebar_badges']['admin.webhooks']['tone']);
        $this->assertSame('webhook', $feed['items'][0]['category']);
    }

    public function test_notification_endpoints_enforce_ownership_and_admin_authorization(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $userA = User::factory()->create(['is_admin' => false]);
        $userB = User::factory()->create(['is_admin' => false]);

        $notifA = AppNotification::query()->create([
            'user_id' => $userA->id,
            'audience' => AppNotification::AUDIENCE_CUSTOMER,
            'category' => 'license',
            'tone' => AppNotification::TONE_SUCCESS,
            'title' => 'Lisensi A aktif',
        ]);

        // Non-admin cannot access admin notification feed
        $this->actingAs($userA)
            ->getJson(route('notifications.feed', ['audience' => 'admin']))
            ->assertForbidden();

        // User B cannot mark read or dismiss User A's notification
        $this->actingAs($userB)
            ->postJson(route('notifications.read', ['notification' => $notifA->id]), ['read' => true])
            ->assertForbidden();

        $this->actingAs($userB)
            ->deleteJson(route('notifications.dismiss', ['notification' => $notifA->id]))
            ->assertForbidden();

        // User A marks read, clears read, and admin endpoints work cleanly
        $this->actingAs($userA)
            ->postJson(route('notifications.read', ['notification' => $notifA->id]), ['read' => true])
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($userA)
            ->deleteJson(route('notifications.clear-read', ['audience' => 'customer']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->actingAs($admin)
            ->postJson(route('notifications.read-all', ['audience' => 'admin']))
            ->assertOk();
    }
}
