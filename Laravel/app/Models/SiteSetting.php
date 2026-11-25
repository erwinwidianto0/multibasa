<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'site_settings_cache_v1';

    protected $fillable = [
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(function (): void {
            static::flushCache();
        });

        static::deleted(function (): void {
            static::flushCache();
        });
    }

    /**
     * Retrieve all settings as a cached associative array [key => value].
     *
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                try {
                    return static::query()
                        ->pluck('value', 'key')
                        ->all();
                } catch (\Throwable) {
                    // Try auto-running migration if the table is missing
                    if (static::autoMigrateIfMissing()) {
                        try {
                            return static::query()
                                ->pluck('value', 'key')
                                ->all();
                        } catch (\Throwable) {
                            return [];
                        }
                    }

                    return [];
                }
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Get a setting value by key with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    /**
     * Set a setting value by key.
     */
    public static function set(string $key, ?string $value): void
    {
        try {
            static::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );

            static::flushCache();
        } catch (\Throwable) {
            if (static::autoMigrateIfMissing()) {
                try {
                    static::query()->updateOrCreate(
                        ['key' => $key],
                        ['value' => $value]
                    );

                    static::flushCache();
                } catch (\Throwable) {
                    // Fail-safe: silently continue if database is read-only
                }
            }
        }
    }

    /**
     * Check if site_settings table exists, attempt automatic migration if missing.
     */
    public static function autoMigrateIfMissing(): bool
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('site_settings')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

                return \Illuminate\Support\Facades\Schema::hasTable('site_settings');
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Flush settings cache.
     */
    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
