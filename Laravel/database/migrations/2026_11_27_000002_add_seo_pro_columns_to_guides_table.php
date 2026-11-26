<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guides')) {
            return;
        }

        Schema::table('guides', function (Blueprint $table): void {
            if (! Schema::hasColumn('guides', 'focus_keywords')) {
                $table->text('focus_keywords')->nullable()->after('meta_description');
            }
            if (! Schema::hasColumn('guides', 'seo_robots')) {
                $table->string('seo_robots', 80)->nullable()->after('focus_keywords');
            }
            if (! Schema::hasColumn('guides', 'canonical_url')) {
                $table->string('canonical_url', 500)->nullable()->after('seo_robots');
            }
            if (! Schema::hasColumn('guides', 'og_title')) {
                $table->string('og_title', 255)->nullable()->after('canonical_url');
            }
            if (! Schema::hasColumn('guides', 'og_description')) {
                $table->text('og_description')->nullable()->after('og_title');
            }
            if (! Schema::hasColumn('guides', 'og_image')) {
                $table->string('og_image', 500)->nullable()->after('og_description');
            }
            if (! Schema::hasColumn('guides', 'schema_type')) {
                $table->string('schema_type', 40)->default('TechArticle')->after('og_image');
            }
            if (! Schema::hasColumn('guides', 'seo_score')) {
                $table->unsignedTinyInteger('seo_score')->default(0)->after('schema_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('guides')) {
            return;
        }

        Schema::table('guides', function (Blueprint $table): void {
            foreach (['seo_score', 'schema_type', 'og_image', 'og_description', 'og_title', 'canonical_url', 'seo_robots', 'focus_keywords'] as $col) {
                if (Schema::hasColumn('guides', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
