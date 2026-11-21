<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('license_key', 64)->unique();
            $table->string('status', 24)->default('active'); // active | expired | revoked
            $table->unsignedInteger('max_activations')->default(1); // 0 = unlimited
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('license_activations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('domain', 191);
            $table->boolean('is_local')->default(false);
            $table->string('plugin_slug', 64)->default('multibasa-pro');
            $table->string('plugin_version', 32)->default('1.0.0');
            $table->string('wp_version', 32)->nullable();
            $table->string('php_version', 32)->nullable();
            $table->timestamp('activated_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();

            $table->unique(['license_id', 'domain', 'plugin_slug'], 'uniq_license_domain_slug');
            $table->index(['license_id', 'deactivated_at', 'is_local'], 'idx_license_active_quota');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_activations');
        Schema::dropIfExists('licenses');
    }
};
