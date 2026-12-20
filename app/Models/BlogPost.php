<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\HasExternalLinks;
use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BlogPost extends Model
{
    use HasTranslations;
    use HasExternalLinks;
    use HasMedia;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'blog_category_id',
        'author_id',
        'title',
        'excerpt',
        'body',
        'read_time_minutes',
        'is_published',
        'published_at',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function mainImageMedia(): ?Media
    {
        return $this->relationLoaded('media')
            ? $this->media->firstWhere('role', 'main')
            : $this->media()->where('role', 'main')->first();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function readTimeLabel(): string
    {
        return __(':n min read', ['n' => $this->read_time_minutes ?? 5]);
    }

    public static function translationType(): string
    {
        return 'blog_post';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return [
            'title' => ($this->attributes['title'] ?? null),
            'excerpt' => ($this->attributes['excerpt'] ?? null),
            'body' => ($this->attributes['body'] ?? null),
            'meta_title' => ($this->attributes['meta_title'] ?? null),
            'meta_description' => ($this->attributes['meta_description'] ?? null),
        ];
    }
}
