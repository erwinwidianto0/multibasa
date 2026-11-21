<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('tagline', 160)->nullable();
            $table->unsignedBigInteger('price_idr');
            $table->unsignedInteger('price_usd')->default(0);
            $table->string('billing_cycle', 24)->default('yearly'); // yearly | lifetime
            $table->unsignedInteger('max_activations')->default(1); // 0 = unlimited
            $table->json('features');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('discount_type', 16)->default('percent'); // percent | fixed
            $table->unsignedBigInteger('discount_value');
            $table->unsignedInteger('max_uses')->default(0); // 0 = unlimited
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('plans');
    }
};
