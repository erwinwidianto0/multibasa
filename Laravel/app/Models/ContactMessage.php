<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class ContactMessage extends Model
{
    public const STATUS_UNREAD = 'unread';
    public const STATUS_READ = 'read';
    public const STATUS_REPLIED = 'replied';
    public const STATUS_ARCHIVED = 'archived';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_UNREAD,
        self::STATUS_READ,
        self::STATUS_REPLIED,
        self::STATUS_ARCHIVED,
    ];

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'general',
        'support',
        'sales',
        'billing',
        'bug',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'whatsapp',
        'category',
        'subject',
        'message',
        'locale',
        'source_url',
        'ip_address',
        'status',
        'recipient_email',
        'mail_sent',
        'mail_error',
        'admin_notes',
        'reply_body',
        'replied_by',
        'read_at',
        'replied_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mail_sent' => 'boolean',
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function repliedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /**
     * Self-healing table creation guard for live servers where migrations lag behind deploys.
     */
    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('contact_messages')) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('contact_messages')) {
                return true;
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
                $table->string('status', 20)->default(self::STATUS_UNREAD)->index();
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

            return Schema::hasTable('contact_messages');
        } catch (\Throwable) {
            return false;
        }
    }

    public function localizedCategoryLabel(): string
    {
        return match ($this->category) {
            'support' => __('contact.cat_support'),
            'sales' => __('contact.cat_sales'),
            'billing' => __('contact.cat_billing'),
            'bug' => __('contact.cat_bug'),
            default => __('contact.cat_general'),
        };
    }

    public function localizedStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_UNREAD => __('admin_messages.status_unread'),
            self::STATUS_READ => __('admin_messages.status_read'),
            self::STATUS_REPLIED => __('admin_messages.status_replied'),
            self::STATUS_ARCHIVED => __('admin_messages.status_archived'),
            default => ucfirst((string) $this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_UNREAD => 'arc-badge-warn',
            self::STATUS_REPLIED => 'arc-badge-ok',
            self::STATUS_ARCHIVED => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            default => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
        };
    }
}
