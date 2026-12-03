<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'google_email')) {
                $afterCol = Schema::hasColumn('users', 'google_id') ? 'google_id' : 'email';
                $table->string('google_email', 255)->nullable()->index()->after($afterCol);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'google_email')) {
                $table->dropIndex(['google_email']);
                $table->dropColumn('google_email');
            }
        });
    }
};
