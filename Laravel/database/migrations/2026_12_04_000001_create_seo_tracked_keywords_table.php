<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_tracked_keywords')) {
            return;
        }

        Schema::create('seo_tracked_keywords', function (Blueprint $table): void {
            $table->id();
            $table->string('keyword', 255)->unique();
            $table->string('target_url', 500)->nullable();
            $table->string('locale', 10)->default('id');
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('impressions')->default(0);
            $table->decimal('ctr', 6, 4)->default(0);
            $table->decimal('position', 6, 2)->nullable();
            $table->decimal('previous_position', 6, 2)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_tracked_keywords');
    }
};
