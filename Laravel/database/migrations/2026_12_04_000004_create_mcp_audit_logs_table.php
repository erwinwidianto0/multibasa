<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_audit_logs')) {
            return;
        }

        Schema::create('mcp_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('method', 64)->index();
            $table->string('tool_name', 80)->nullable()->index();
            $table->unsignedBigInteger('guide_id')->nullable()->index();
            $table->string('status', 20)->default('ok')->index();
            $table->string('summary', 255);
            $table->string('ip_address', 64)->nullable();
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_audit_logs');
    }
};
