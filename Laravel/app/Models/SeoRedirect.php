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

    /**
     * Normalized + percent-decoded path used for rule comparisons, so Unicode slugs
     * (`/ja/ガイド/...`) match whether the request/rule is stored encoded or decoded.
     */
    public static function comparablePath(string $raw): string
    {
        return self::normalizePath(rawurldecode($raw));
    }

    /**
     * Loop-safe auto-redirect writer used whenever a published guide slug changes.
     *
     * Guarantees: (1) the NEW live URL is never the source of an active exact rule
     * (prevents A->B + B->A infinite 301 loops after reverting a slug), and
     * (2) older rules pointing at the OLD path are re-pointed to the NEW path (no chains).
     */
    public static function upsertSlugRedirect(string $oldPath, string $newPath, string $notes): void
    {
        $old = self::comparablePath($oldPath);
        $new = self::comparablePath($newPath);
        if ($old === $new || self::isProtectedPath($old)) {
            return;
        }

        $exactRules = self::query()->where('match_type', self::MATCH_EXACT)->get();
        foreach ($exactRules as $rule) {
            $src = self::comparablePath((string) $rule->source_path);
            $dest = str_starts_with(trim((string) $rule->destination_url), '/')
                ? self::comparablePath((string) $rule->destination_url)
                : null;

            if ($src === $new) {
                $rule->delete();
                continue;
            }
            if ($dest === $old && $src !== $old) {
                $rule->forceFill(['destination_url' => $new])->save();
            }
        }

        self::query()->updateOrCreate(
            ['source_path' => $old, 'match_type' => self::MATCH_EXACT],
            [
                'destination_url' => $new,
                'status_code' => 301,
                'is_active' => true,
                'notes' => $notes,
            ]
        );
    }

    public static function isProtectedPath(string $path): bool
    {
        $norm = self::normalizePath($path);
        $prefixes = ['/admin', '/api', '/dashboard', '/login', '/register', '/build', '/images', '/media', '/notifications', '/up'];
        foreach ((array) config('locales.supported', ['en', 'id']) as $loc) {
            $code = strtolower(trim((string) $loc));
            if ($code === '') {
                continue;
            }
            $prefixes[] = '/' . $code . '/admin';
            $prefixes[] = '/' . $code . '/dashboard';
            $prefixes[] = '/' . $code . '/login';
            $prefixes[] = '/' . $code . '/register';
        }
        foreach ($prefixes as $prefix) {
            if ($norm === $prefix || str_starts_with($norm, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
