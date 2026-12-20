<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A shop section. Its photo (media role main) is the tile on the home page; without one a product photo is used. */
class Category extends Model
{
    use HasTranslations;
    use HasMedia;

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'description',
        'sort_order',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function catalogProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public static function translationType(): string
    {
        return 'category';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return [
            'name' => ($this->attributes['name'] ?? null),
            'description' => ($this->attributes['description'] ?? null),
            'meta_title' => ($this->attributes['meta_title'] ?? null),
            'meta_description' => ($this->attributes['meta_description'] ?? null),
        ];
    }
}
