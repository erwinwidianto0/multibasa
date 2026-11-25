<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plugin_releases', function (Blueprint $table): void {
            if (!Schema::hasColumn('plugin_releases', 'notified_at')) {
                $table->timestamp('notified_at')->nullable()->after('published_at');
            }
            if (!Schema::hasColumn('plugin_releases', 'notified_count')) {
                $table->unsignedInteger('notified_count')->default(0)->after('notified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plugin_releases', function (Blueprint $table): void {
            if (Schema::hasColumn('plugin_releases', 'notified_count')) {
                $table->dropColumn('notified_count');
            }
            if (Schema::hasColumn('plugin_releases', 'notified_at')) {
                $table->dropColumn('notified_at');
            }
        });
    }
};
