<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class SeoRedirect extends Model
{
    public const MATCH_EXACT = 'exact';
    public const MATCH_PREFIX = 'prefix';
    public const MATCH_REGEX = 'regex';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_path',
        'match_type',
        'destination_url',
        'status_code',
        'hits',
        'is_active',
        'last_hit_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'is_active' => 'boolean',
            'last_hit_at' => 'datetime',
        ];
    }

    public static function ensureTableExists(): bool
    {
        try {
            if (Schema::hasTable('seo_redirects')) {
                return true;
            }

            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('seo_redirects')) {
                return true;
            }

            Schema::create('seo_redirects', function (Blueprint $table): void {
                $table->id();
                $table->string('source_path', 500)->index();
                $table->string('match_type', 16)->default(self::MATCH_EXACT);
                $table->string('destination_url', 500)->nullable();
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedBigInteger('hits')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('last_hit_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });

            return Schema::hasTable('seo_redirects');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function normalizePath(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '/';
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $parsedPath = parse_url($trimmed, PHP_URL_PATH);
            $trimmed = is_string($parsedPath) ? $parsedPath : '/';
        }

        $trimmed = '/'.ltrim($trimmed, '/');

        return $trimmed !== '/' ? rtrim($trimmed, '/') : '/';
    }

    public static function isProtectedPath(string $path): bool
    {
        $norm = self::normalizePath($path);
        foreach (['/admin', '/en/admin', '/api', '/dashboard', '/en/dashboard', '/login', '/en/login', '/register', '/en/register', '/build', '/images', '/media', '/notifications', '/up'] as $prefix) {
            if ($norm === $prefix || str_starts_with($norm, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
