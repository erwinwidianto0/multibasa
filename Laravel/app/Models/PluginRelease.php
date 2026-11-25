<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PluginRelease extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'plugin_slug',
        'version',
        'zip_path',
        'sha256',
        'requires_wp',
        'tested_up_to',
        'requires_php',
        'changelog_html',
        'is_published',
        'published_at',
        'notified_at',
        'notified_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'notified_at' => 'datetime',
            'notified_count' => 'integer',
        ];
    }

    public static function latestPublished(string $pluginSlug): ?self
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, self> $releases */
        $releases = self::query()
            ->where('plugin_slug', $pluginSlug)
            ->where('is_published', true)
            ->get();

        if ($releases->isEmpty()) {
            return null;
        }

        return $releases
            ->sort(static fn (self $a, self $b): int => version_compare($b->version, $a->version))
            ->first();
    }
}
