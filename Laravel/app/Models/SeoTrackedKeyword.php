<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SeoTrackedKeyword extends Model
{
    private static ?bool $tableExistsCache = null;

    protected $fillable = [
        'keyword',
        'target_url',
        'locale',
        'clicks',
        'impressions',
        'ctr',
        'position',
        'previous_position',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'clicks' => 'integer',
            'impressions' => 'integer',
            'ctr' => 'float',
            'position' => 'float',
            'previous_position' => 'float',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function resetSchemaCache(): void
    {
        self::$tableExistsCache = null;
    }

    public static function ensureTableExists(): bool
    {
        if (self::$tableExistsCache === true && ! app()->runningUnitTests()) {
            return true;
        }

        try {
            if (! Schema::hasTable('seo_tracked_keywords')) {
                Schema::create('seo_tracked_keywords', function (Blueprint $table): void {
                    $table->id();
                    $table->string('keyword', 255)->unique();
                    $table->string('target_url', 500)->nullable();
                    $table->string('locale', 10)->default('id');
                    $table->unsignedInteger('clicks')->default(0);
                    $table->unsignedInteger('impressions')->default(0);
                    $table->decimal('ctr', 6, 4)->default(0);
                    $table->decimal('position', 6, 2)->nullable();
                    $table->decimal('previous_position', 6, 2)->nullable();
                    $table->timestamp('last_synced_at')->nullable();
                    $table->timestamps();
                });
            }
            self::$tableExistsCache = true;
        } catch (\Throwable) {
            self::$tableExistsCache = false;
        }

        return self::$tableExistsCache;
    }

    /**
     * Positive delta means ranking improved (moved closer to #1).
     */
    public function positionDelta(): ?float
    {
        if ($this->position === null || $this->previous_position === null) {
            return null;
        }

        return round($this->previous_position - $this->position, 1);
    }
}
