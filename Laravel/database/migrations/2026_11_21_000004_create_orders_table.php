<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_email', 160);
            $table->string('customer_whatsapp', 32)->nullable();
            $table->string('gateway', 24); // midtrans | manual_bank
            $table->string('gateway_reference', 120)->nullable()->unique();
            $table->string('snap_token', 255)->nullable();
            $table->unsignedBigInteger('amount_idr');
            $table->unsignedBigInteger('discount_idr')->default(0);
            $table->unsignedSmallInteger('unique_code')->default(0);
            $table->unsignedBigInteger('payable_amount_idr');
            $table->string('coupon_code', 40)->nullable();
            $table->string('status', 32)->default('pending'); // pending | awaiting_verification | paid | rejected | expired | refunded
            $table->string('payment_proof_path', 255)->nullable();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('payment_url', 512)->nullable();
            $table->timestamps();

            $table->index(['gateway', 'status']);
            $table->index(['customer_email', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
