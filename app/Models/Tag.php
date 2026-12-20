<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    use HasTranslations;
    protected $fillable = ['type', 'code', 'name', 'group', 'avoidable'];

    /** Filter groups, in the order the storefront and the manager show them. */
    public const GROUPS = [
        'purpose' => 'Purpose',
        'style' => 'Style',
        'material' => 'Material',
        'construction' => 'Construction',
        'language' => 'Instructions',
    ];

    protected function casts(): array
    {
        return ['avoidable' => 'boolean'];
    }

    /** Shopper filters only: smm-admin keeps its SEO keywords here too (type = keyword). */
    protected static function booted(): void
    {
        static::addGlobalScope('filter', fn (Builder $q) => $q->where($q->qualifyColumn('type'), 'filter'));
    }

    public function blogPosts(): MorphToMany
    {
        return $this->morphedByMany(BlogPost::class, 'taggable');
    }

    public function pages(): MorphToMany
    {
        return $this->morphedByMany(Page::class, 'taggable');
    }

    public function products(): MorphToMany
    {
        return $this->morphedByMany(Product::class, 'taggable');
    }

    public static function translationType(): string
    {
        return 'tag';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return ['name' => ($this->attributes['name'] ?? null)];
    }
}
