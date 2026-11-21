<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_releases', function (Blueprint $table): void {
            $table->id();
            $table->string('plugin_slug', 64)->default('multibasa-pro');
            $table->string('version', 32);
            $table->string('zip_path', 255);
            $table->char('sha256', 64);
            $table->string('requires_wp', 16)->default('6.4');
            $table->string('tested_up_to', 16)->default('6.8');
            $table->string('requires_php', 16)->default('8.0');
            $table->longText('changelog_html');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['plugin_slug', 'version']);
        });

        Schema::create('webhook_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway', 32);
            $table->string('event_id', 191)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->longText('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['gateway', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('plugin_releases');
    }
};
