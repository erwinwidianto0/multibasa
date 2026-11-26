<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class Seo404Log extends Model
{
    protected $table = 'seo_404_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'full_url',
        'referer',
        'user_agent',
        'hits',
        'last_hit_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('seo_404_logs')) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('seo_404_logs')) {
                return true;
            }

            Schema::create('seo_404_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('path', 500)->index();
                $table->string('full_url', 700)->nullable();
                $table->string('referer', 500)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->unsignedBigInteger('hits')->default(1);
                $table->timestamp('last_hit_at')->nullable()->index();
                $table->timestamps();
            });

            return Schema::hasTable('seo_404_logs');
        } catch (\Throwable) {
            return false;
        }
    }
}
