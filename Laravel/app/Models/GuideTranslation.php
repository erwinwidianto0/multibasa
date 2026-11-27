<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuideTranslation extends Model
{
    protected $fillable = [
        'guide_id',
        'locale',
        'title',
        'slug',
        'excerpt',
        'content_html',
        'author_role',
        'image_alt',
        'meta_title',
        'meta_description',
        'focus_keywords',
        'og_title',
        'og_description',
    ];

    public function guide(): BelongsTo
    {
        return $this->belongsTo(Guide::class, 'guide_id');
    }
}
