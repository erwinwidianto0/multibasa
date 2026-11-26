<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class FreeInstallation extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_UPGRADED = 'upgraded';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'site_hash',
        'domain',
        'is_local',
        'edition',
        'plugin_version',
        'wp_version',
        'php_version',
        'default_locale',
        'target_locales_count',
        'ai_provider',
        'status',
        'first_seen_at',
        'last_seen_at',
        'deactivated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_local' => 'boolean',
            'target_locales_count' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * Self-healing schema guard before querying or writing telemetry rows.
     */
    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('free_installations')) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('free_installations')) {
                return true;
            }

            Schema::create('free_installations', function (Blueprint $table): void {
                $table->id();
                $table->string('site_hash', 64)->unique();
                $table->string('domain', 255)->index();
                $table->boolean('is_local')->default(false)->index();
                $table->string('edition', 16)->default('free');
                $table->string('plugin_version', 32)->default('1.0.0')->index();
                $table->string('wp_version', 32)->nullable();
                $table->string('php_version', 32)->nullable();
                $table->string('default_locale', 24)->nullable();
                $table->unsignedSmallInteger('target_locales_count')->default(0);
                $table->string('ai_provider', 32)->nullable();
                $table->string('status', 20)->default(self::STATUS_ACTIVE)->index();
                $table->timestamp('first_seen_at')->nullable();
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->timestamp('deactivated_at')->nullable();
                $table->timestamps();
            });

            return Schema::hasTable('free_installations');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Mark opted-in free installation rows as upgraded when a Pro license activates on that domain.
     */
    public static function markUpgradedByDomain(string $normalizedDomain): int
    {
        if ($normalizedDomain === '' || ! self::ensureTableExists()) {
            return 0;
        }

        return static::query()
            ->where('domain', $normalizedDomain)
            ->where('status', '!=', self::STATUS_UPGRADED)
            ->update([
                'status' => self::STATUS_UPGRADED,
                'updated_at' => now(),
            ]);
    }
}
