<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class AppNotification extends Model
{
    public const AUDIENCE_ADMIN = 'admin';

    public const AUDIENCE_CUSTOMER = 'customer';

    public const TONE_INFO = 'info';

    public const TONE_SUCCESS = 'success';

    public const TONE_WARNING = 'warning';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'audience',
        'category',
        'tone',
        'title',
        'description',
        'action_url',
        'action_label',
        'meta',
        'read_at',
        'dismissed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'meta' => 'array',
            'read_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveFor(Builder $query, int $userId, string $audience): Builder
    {
        return $query->where('user_id', $userId)
            ->where('audience', $audience)
            ->whereNull('dismissed_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Self-healing guard for deployments before manual `php artisan migrate`.
     */
    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('app_notifications')) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);

            return Schema::hasTable('app_notifications');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toFrontendPayload(): array
    {
        return [
            'id' => (int) $this->id,
            'category' => (string) $this->category,
            'tone' => (string) $this->tone,
            'title' => (string) $this->title,
            'description' => (string) ($this->description ?? ''),
            'action_url' => $this->action_url !== null ? (string) $this->action_url : null,
            'action_label' => $this->action_label !== null ? (string) $this->action_label : null,
            'read' => $this->read_at !== null,
            'time' => self::formatShortRelativeTime($this->created_at),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    public static function formatShortRelativeTime(?Carbon $dt): string
    {
        if ($dt === null) {
            return 'Baru';
        }

        $diffSeconds = max(0, (int) $dt->diffInSeconds(now(), false));
        if ($diffSeconds < 60) {
            return 'Baru saja';
        }

        $minutes = (int) floor($diffSeconds / 60);
        if ($minutes < 60) {
            return $minutes.'m';
        }

        $hours = (int) floor($minutes / 60);
        if ($hours < 24) {
            return $hours.'j';
        }

        $days = (int) floor($hours / 24);
        if ($days < 7) {
            return $days.'h';
        }

        return $dt->translatedFormat('d M');
    }
}
