<?php

namespace App\Models;

use App\Models\Concerns\HasExternalLinks;
use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasExternalLinks;
    use HasMedia;
    use SoftDeletes;

    protected $fillable = [
        'legacy_id',
        'code',
        'category_id',
        'name',
        'short_description',
        'description',
        'price',
        'compare_price',
        'currency',
        'skill_level',
        'is_free',
        'is_bundle',
        'is_published',
        'is_featured',
        'sort_order',
        'meta_title',
        'meta_description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'is_free' => 'boolean',
            'is_bundle' => 'boolean',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class)->orderBy('sort_order');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProductDetail::class)->orderBy('sort_order');
    }

    public function listItems(): HasMany
    {
        return $this->hasMany(ProductListItem::class)->orderBy('sort_order');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeShop(Builder $query): Builder
    {
        return $query->published()->where('is_free', false);
    }

    public function formattedPrice(): string
    {
        return '$' . number_format((float) $this->price, 2);
    }

    public function mainImageMedia(): ?Media
    {
        return $this->relationLoaded('media')
            ? $this->media->firstWhere('role', 'main')
            : $this->media()->where('role', 'main')->first();
    }

    public function skillLevelLabel(): string
    {
        return match ($this->skill_level) {
            'beginner' => 'Beginner',
            'intermediate' => 'Intermediate',
            'hard' => 'Hard',
            default => ucfirst((string) $this->skill_level),
        };
    }

    public function primaryCategory(): ?Category
    {
        if ($this->relationLoaded('categories') && $this->categories->isNotEmpty()) {
            return $this->categories->first();
        }

        return $this->category;
    }

    public function hasVideos(): bool
    {
        if ($this->linkOfType('youtube')) {
            return true;
        }

        return $this->relationLoaded('media')
            ? $this->media->contains(fn (Media $media) => $media->type === 'video')
            : $this->media()->where('type', 'video')->exists();
    }

    public function hasDownloadableFiles(): bool
    {
        return $this->relationLoaded('files')
            ? $this->files->contains(fn (ProductFile $file) => $file->file_type !== 'video')
            : $this->files()->where('file_type', '!=', 'video')->exists();
    }
}
