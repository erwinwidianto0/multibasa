<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guide_category_translations')) {
            Schema::create('guide_category_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('guide_category_id')
                    ->constrained('guide_categories')
                    ->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('name', 120);
                $table->string('slug', 120);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique(['guide_category_id', 'locale'], 'uq_gcat_trans_cat_locale');
                $table->unique(['locale', 'slug'], 'uq_gcat_trans_locale_slug');
            });
        }

        if (! Schema::hasTable('guide_translations')) {
            Schema::create('guide_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('guide_id')
                    ->constrained('guides')
                    ->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('title', 200);
                $table->string('slug', 200);
                $table->text('excerpt');
                $table->longText('content_html');
                $table->string('author_role', 120)->nullable();
                $table->string('image_alt', 200)->nullable();
                $table->string('meta_title', 200)->nullable();
                $table->string('meta_description', 320)->nullable();
                $table->string('focus_keywords', 255)->nullable();
                $table->string('og_title', 200)->nullable();
                $table->string('og_description', 320)->nullable();
                $table->timestamps();

                $table->unique(['guide_id', 'locale'], 'uq_guide_trans_guide_locale');
                $table->unique(['locale', 'slug'], 'uq_guide_trans_locale_slug');
            });
        }

        if (! Schema::hasTable('plan_translations')) {
            Schema::create('plan_translations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('plan_id')
                    ->constrained('plans')
                    ->cascadeOnDelete();
                $table->string('locale', 10);
                $table->string('name', 120);
                $table->string('tagline', 255)->nullable();
                $table->json('features')->nullable();
                $table->timestamps();

                $table->unique(['plan_id', 'locale'], 'uq_plan_trans_plan_locale');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_translations');
        Schema::dropIfExists('guide_translations');
        Schema::dropIfExists('guide_category_translations');
    }
};
