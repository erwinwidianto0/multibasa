<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\LicenseIssuedMail;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config()->set('services.midtrans.server_key', 'unit-test-midtrans-key-secret');
    }

    public function test_invalid_signature_returns_403_and_logs_webhook(): void
    {
        $plan = Plan::query()->where('slug', 'personal')->firstOrFail();
        $order = Order::query()->create([
            'order_number' => 'MB-TEST-001',
            'plan_id' => $plan->id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'gateway' => Order::GATEWAY_MIDTRANS,
            'amount_idr' => 199000,
            'discount_idr' => 0,
            'unique_code' => 0,
            'payable_amount_idr' => 199000,
            'status' => Order::STATUS_PENDING,
        ]);

        $res = $this->postJson('/api/v1/webhooks/midtrans', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '199000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'forged-signature',
        ]);

        $res->assertStatus(403);
        $this->assertDatabaseHas('webhook_logs', [
            'gateway' => 'midtrans',
            'signature_valid' => false,
        ]);
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_valid_settlement_is_idempotent_and_refund_auto_revokes_license(): void
    {
        Mail::fake();

        $plan = Plan::query()->where('slug', 'business')->firstOrFail();
        $order = Order::query()->create([
            'order_number' => 'MB-TEST-002',
            'plan_id' => $plan->id,
            'customer_name' => 'Siti Rahma',
            'customer_email' => 'siti@example.com',
            'gateway' => Order::GATEWAY_MIDTRANS,
            'amount_idr' => 499000,
            'discount_idr' => 0,
            'unique_code' => 0,
            'payable_amount_idr' => 499000,
            'status' => Order::STATUS_PENDING,
        ]);

        $rawGross = '499000.00';
        $sig = hash('sha512', $order->order_number.'200'.$rawGross.'unit-test-midtrans-key-secret');

        $payload = [
            'order_id' => $order->order_number,
            'transaction_id' => 'tx-mid-12345',
            'status_code' => '200',
            'gross_amount' => $rawGross,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ];

        // Deliver webhook TWICE -> must stay 100% idempotent (1 license, 1 email).
        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk()->assertJsonPath('status', 'paid');
        $this->postJson('/api/v1/webhooks/midtrans', $payload)->assertOk()->assertJsonPath('status', 'paid');

        $this->assertSame(1, License::query()->where('order_id', $order->id)->count());
        Mail::assertQueued(LicenseIssuedMail::class, 1);

        $license = License::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(License::STATUS_ACTIVE, $license->status);

        // Now deliver Refund webhook -> auto-revokes license!
        $refundPayload = array_merge($payload, [
            'transaction_id' => 'tx-mid-refund-1',
            'transaction_status' => 'refund',
        ]);
        $this->postJson('/api/v1/webhooks/midtrans', $refundPayload)
            ->assertOk()
            ->assertJsonPath('status', 'refunded');

        $this->assertSame(Order::STATUS_REFUNDED, $order->fresh()->status);
        $this->assertSame(License::STATUS_REVOKED, $license->fresh()->status);
    }
}
