<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\LicenseIssuedMail;
use App\Mail\ManualTransferInstructionMail;
use App\Mail\ManualTransferRejectedMail;
use App\Models\BankAccount;
use App\Models\License;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualBankTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_manual_transfer_checkout_private_proof_upload_and_admin_approve_reject(): void
    {
        Mail::fake();
        Storage::fake('payment_proofs');

        $bank = BankAccount::query()->firstOrFail();
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $regularUser = User::factory()->create(['is_admin' => false]);

        // 1. Place order via Manual Bank Transfer with coupon LAUNCH20
        $checkoutRes = $this->post('/checkout/personal', [
            'customer_name' => 'Andi Wijaya',
            'customer_email' => 'andi@tokoumkm.id',
            'customer_whatsapp' => '08123456789',
            'coupon_code' => 'LAUNCH20',
            'gateway' => Order::GATEWAY_MANUAL_BANK,
            'bank_account_id' => $bank->id,
        ]);

        $order = Order::query()->where('customer_email', 'andi@tokoumkm.id')->firstOrFail();
        $checkoutRes->assertRedirect(route('orders.show', ['orderNumber' => $order->order_number]));

        $this->assertGreaterThanOrEqual(101, $order->unique_code);
        $this->assertLessThanOrEqual(999, $order->unique_code);
        $this->assertSame(199000 - $order->discount_idr + $order->unique_code, $order->payable_amount_idr);
        Mail::assertQueued(ManualTransferInstructionMail::class, 1);

        // 2. Reject dangerous file upload (.php)
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->post(route('orders.upload-proof', ['orderNumber' => $order->order_number]), [
            'proof' => $badFile,
        ])->assertSessionHasErrors('proof');

        // 3. Upload valid transfer proof -> stored strictly in private payment_proofs disk
        $goodProof = UploadedFile::fake()->image('bukti-bca.jpg', 600, 800);
        $this->post(route('orders.upload-proof', ['orderNumber' => $order->order_number]), [
            'proof' => $goodProof,
        ])->assertRedirect(route('orders.show', ['orderNumber' => $order->order_number]));

        $order->refresh();
        $this->assertSame(Order::STATUS_AWAITING_VERIFICATION, $order->status);
        $this->assertNotNull($order->payment_proof_path);
        Storage::disk('payment_proofs')->assertExists((string) $order->payment_proof_path);

        // 4. Non-admin MUST receive 403 when trying to access private proof or admin panel
        $this->actingAs($regularUser)
            ->get(route('admin.orders.proof', ['order' => $order->id]))
            ->assertStatus(403);
        $this->actingAs($regularUser)
            ->get(route('admin.index'))
            ->assertStatus(403);

        // 5. Admin can view private proof (200 OK)
        $this->actingAs($admin)
            ->get(route('admin.orders.proof', ['order' => $order->id]))
            ->assertOk();

        // 6. Admin rejects first -> status rejected + rejection email queued
        $this->actingAs($admin)
            ->post(route('admin.orders.reject', ['order' => $order->id]), [
                'rejection_reason' => 'Foto buram, mohon unggah ulang.',
            ])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_REJECTED, $order->fresh()->status);
        Mail::assertQueued(ManualTransferRejectedMail::class, 1);

        // 7. Customer re-uploads clear PDF proof
        $clearProof = UploadedFile::fake()->create('resi-transfer.pdf', 120, 'application/pdf');
        $this->post(route('orders.upload-proof', ['orderNumber' => $order->order_number]), [
            'proof' => $clearProof,
        ])->assertRedirect();

        // 8. Admin approves TWICE -> strictly idempotent (1 license issued, 1 email queued)
        $this->actingAs($admin)->post(route('admin.orders.approve', ['order' => $order->id]))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.orders.approve', ['order' => $order->id]))->assertRedirect();

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame(1, License::query()->where('order_id', $order->id)->count());
        Mail::assertQueued(LicenseIssuedMail::class, 1);
    }
}
