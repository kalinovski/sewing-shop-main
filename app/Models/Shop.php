<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    use HasMedia;

    protected $fillable = [
        'code',
        'name',
        'tagline',
        'badge_label',
        'theme',
        'cta_label',
        'description',
        'images',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Storefronts only: smm-admin also keeps marketing channels (kind = channel) in this table. */
    protected static function booted(): void
    {
        static::addGlobalScope('store', fn (Builder $q) => $q->where($q->qualifyColumn('kind'), 'store'));
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function accentColor(): string
    {
        return match ($this->theme) {
            'mint' => '#8fc2a5',
            default => '#a48fc6',
        };
    }

    public function panelBackground(): string
    {
        return match ($this->theme) {
            'mint' => '#e4f0e9',
            default => '#f3e9ee',
        };
    }

    /**
     * Mosaic images for the home brand cards — one random photo from each of N different products.
     * Falls back to shop media, then a placeholder.
     */
    public function imageSlots(int $count = 3): array
    {
        $fallback = asset('images/placeholder-product.png');

        $productImages = $this->products()
            ->with('media')
            ->where('is_published', true)
            ->get()
            ->map(function (Product $product) {
                $images = $product->media
                    ->where('type', 'image')
                    ->sortBy('sort_order')
                    ->values();

                if ($images->isEmpty()) {
                    return null;
                }

                $main = $images->firstWhere('role', 'main') ?? $images->first();

                return $main->card_url;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        shuffle($productImages);

        if (count($productImages) >= $count) {
            return array_slice($productImages, 0, $count);
        }

        $fromShop = $this->media()
            ->where('type', 'image')
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($media) => $media->card_url)
            ->filter()
            ->values()
            ->all();

        $legacy = array_values(array_filter($this->images ?? []));

        $images = array_values(array_unique([...$productImages, ...$fromShop, ...$legacy]));

        while (count($images) < $count) {
            $images[] = $fallback;
        }

        return array_slice($images, 0, $count);
    }
}
