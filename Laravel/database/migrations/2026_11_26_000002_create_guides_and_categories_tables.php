<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('guide_categories')) {
            Schema::create('guide_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 100)->unique();
                $table->string('slug', 120)->unique();
                $table->string('color', 20)->default('teal');
                $table->text('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guides')) {
            Schema::create('guides', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('guide_category_id')
                    ->nullable()
                    ->constrained('guide_categories')
                    ->nullOnDelete();
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->string('title', 255);
                $table->string('slug', 255)->unique();
                $table->text('excerpt');
                $table->longText('content_html');
                $table->string('author_name', 150)->default('Tim MultiBasa');
                $table->string('author_role', 150)->nullable();
                $table->string('author_avatar', 255)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->string('image_alt', 255)->nullable();
                $table->unsignedSmallInteger('read_time')->default(4);
                $table->string('status', 20)->default('draft')->index();
                $table->boolean('is_featured')->default(false)->index();
                $table->string('meta_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->timestamp('published_at')->nullable()->index();
                $table->softDeletes();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guides');
        Schema::dropIfExists('guide_categories');
    }
};
