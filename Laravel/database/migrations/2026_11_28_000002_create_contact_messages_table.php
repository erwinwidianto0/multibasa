<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_messages')) {
            return;
        }

        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 180)->index();
            $table->string('whatsapp', 40)->nullable();
            $table->string('category', 32)->default('general')->index();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('locale', 8)->default('id');
            $table->string('source_url', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('status', 20)->default('unread')->index();
            $table->string('recipient_email', 180)->nullable();
            $table->boolean('mail_sent')->default(false)->index();
            $table->text('mail_error')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('reply_body')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
