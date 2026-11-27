<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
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
        $meta = is_array($this->meta) ? $this->meta : [];
        $i18n = is_array($meta['i18n'] ?? null) ? $meta['i18n'] : [];

        $title = isset($i18n['title_key']) && is_string($i18n['title_key'])
            ? __($i18n['title_key'], $this->resolveTranslationParams($i18n['title_params'] ?? []))
            : (string) $this->title;

        $description = isset($i18n['desc_key']) && is_string($i18n['desc_key'])
            ? __($i18n['desc_key'], $this->resolveTranslationParams($i18n['desc_params'] ?? []))
            : (string) ($this->description ?? '');

        $actionLabel = isset($i18n['action_key']) && is_string($i18n['action_key'])
            ? __($i18n['action_key'])
            : ($this->action_label !== null ? (string) $this->action_label : null);

        $actionUrl = isset($i18n['route_name']) && is_string($i18n['route_name']) && Route::has($i18n['route_name'])
            ? lroute($i18n['route_name'], is_array($i18n['route_params'] ?? null) ? $i18n['route_params'] : [])
            : ($this->action_url !== null ? (string) $this->action_url : null);

        return [
            'id' => (int) $this->id,
            'category' => (string) $this->category,
            'tone' => (string) $this->tone,
            'title' => $title,
            'description' => $description,
            'action_url' => $actionUrl,
            'action_label' => $actionLabel,
            'read' => $this->read_at !== null,
            'time' => self::formatShortRelativeTime($this->created_at),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Resolve scalar or key-mapped nested parameters for notification translation.
     *
     * @param  mixed  $rawParams
     * @return array<string, int|string>
     */
    private function resolveTranslationParams(mixed $rawParams): array
    {
        if (! is_array($rawParams)) {
            return [];
        }

        $resolved = [];
        foreach ($rawParams as $k => $v) {
            if (is_array($v) && isset($v['key']) && is_string($v['key'])) {
                $resolved[(string) $k] = __($v['key']);
            } elseif (is_scalar($v)) {
                $resolved[(string) $k] = (string) $v;
            }
        }

        return $resolved;
    }

    public static function formatShortRelativeTime(?Carbon $dt): string
    {
        if ($dt === null) {
            return __('notifications.time_new');
        }

        $diffSeconds = max(0, (int) $dt->diffInSeconds(now(), false));
        if ($diffSeconds < 60) {
            return __('notifications.time_just_now');
        }

        $minutes = (int) floor($diffSeconds / 60);
        if ($minutes < 60) {
            return str_replace(' ', '', __('notifications.time_minutes', ['n' => $minutes]));
        }

        $hours = (int) floor($minutes / 60);
        if ($hours < 24) {
            return str_replace(' ', '', __('notifications.time_hours', ['n' => $hours]));
        }

        $days = (int) floor($hours / 24);
        if ($days < 7) {
            return str_replace(' ', '', __('notifications.time_days', ['n' => $days]));
        }

        return $dt->locale(current_locale())->translatedFormat('d M');
    }
}
