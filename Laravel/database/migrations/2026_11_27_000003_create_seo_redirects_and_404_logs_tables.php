<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('source_path', 500)->index();
                $table->string('match_type', 16)->default('exact');
                $table->string('destination_url', 500)->nullable();
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedBigInteger('hits')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('last_hit_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('seo_404_logs')) {
            Schema::create('seo_404_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('path', 500)->index();
                $table->string('full_url', 700)->nullable();
                $table->string('referer', 500)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->unsignedBigInteger('hits')->default(1);
                $table->timestamp('last_hit_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_404_logs');
        Schema::dropIfExists('seo_redirects');
    }
};
