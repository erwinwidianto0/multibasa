<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GuideCategory extends Model
{
    /**
     * Arc UI categorical badge colors (strictly separate from status tones).
     *
     * @var array<string, string>
     */
    public const COLORS = [
        'teal' => 'Teal',
        'sky' => 'Biru langit',
        'violet' => 'Ungu lembut',
        'amber' => 'Kuning hangat',
        'rose' => 'Mawar',
    ];

    protected $fillable = [
        'name',
        'slug',
        'color',
        'description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function guides(): HasMany
    {
        return $this->hasMany(Guide::class, 'guide_category_id');
    }

    public function publishedGuides(): HasMany
    {
        return $this->hasMany(Guide::class, 'guide_category_id')
            ->where('status', Guide::STATUS_PUBLISHED);
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'kategori';
        }

        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
