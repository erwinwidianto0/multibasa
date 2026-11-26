<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('free_installations', function (Blueprint $table): void {
            $table->id();
            $table->string('site_hash', 64)->unique();
            $table->string('domain', 255)->index();
            $table->boolean('is_local')->default(false)->index();
            $table->string('edition', 16)->default('free');
            $table->string('plugin_version', 32)->default('1.0.0')->index();
            $table->string('wp_version', 32)->nullable();
            $table->string('php_version', 32)->nullable();
            $table->string('default_locale', 24)->nullable();
            $table->unsignedSmallInteger('target_locales_count')->default(0);
            $table->string('ai_provider', 32)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('free_installations');
    }
};
