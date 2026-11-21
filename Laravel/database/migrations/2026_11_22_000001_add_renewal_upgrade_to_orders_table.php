<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('order_type', 20)->default('new')->after('order_number');
            $table->foreignId('target_license_id')
                ->nullable()
                ->after('plan_id')
                ->constrained('licenses')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('target_license_id');
            $table->dropColumn('order_type');
        });
    }
};
