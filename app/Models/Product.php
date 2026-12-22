<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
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
    use HasTranslations;
    use HasExternalLinks;
    use HasMedia;
    use SoftDeletes;

    protected $fillable = [
        'legacy_id',
        'shop_id',
        'code',
        'category_id',
        'collection_id',
        'collection',
        'name',
        'short_description',
        'description',
        'price',
        'compare_price',
        'currency',
        'skill_level',
        'sew_time',
        'size',
        'is_free',
        'is_bundle',
        'is_published',
        'is_featured',
        'sales_count',
        'sales_synced_at',
        'sort_order',
        'meta_title',
        'meta_description',
        'published_at',
        'kind',
        'link',
        'etsy_listing_id',
        'is_active',
        'print_formats',
    ];

    /** Sold on the site. */
    public const KIND_PATTERN = 'pattern';

    /** A YouTube tutorial: kept in the catalog for marketing (smm-admin), never shown in the shop. */
    public const KIND_VIDEO = 'video';

    /** Storefront filters kept on the product itself (one value each). */
    public const SKILL_LEVELS = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'];

    public const SEW_TIMES = ['quick' => 'Under 1 hour', 'evening' => 'One evening', 'long' => 'Several evenings'];

    /** Judged within the product's own type: a large pouch is still smaller than a large tote. */
    public const SIZES = ['mini' => 'Mini', 'small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'is_free' => 'boolean',
            'is_bundle' => 'boolean',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sales_count' => 'integer',
            'sales_synced_at' => 'datetime',
            'published_at' => 'datetime',
            'is_active' => 'boolean',
            'is_new' => 'boolean',
            'is_evergreen' => 'boolean',
            'season' => 'array',
            'features' => 'array',
            'measurements' => 'array',
            'materials' => 'array',
        ];
    }

    /** The shop only ever sees patterns. smm-admin works with the same table and sees everything. */
    protected static function booted(): void
    {
        static::addGlobalScope('pattern', fn (Builder $q) => $q->where($q->qualifyColumn('kind'), self::KIND_PATTERN));
    }

    /** Plain text (Etsy listing, smm-admin) → the HTML kept in `description`. */
    public static function formatDescription(string $text): string
    {
        $html = [];

        foreach (preg_split("/\r\n|\n|\r/", trim($text)) ?: [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $escaped = e($paragraph);
            $html[] = '<p>'.(preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped).'</p>';
        }

        return implode("\n", $html);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /** Private working files (CorelDRAW sources, sale PDFs); manager only. */
    public function productCollection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'collection_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(ProductAsset::class)->orderBy('id');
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

    /** Shopper filters (tags.type = filter). */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps();
    }

    /** SEO / Etsy keywords kept by smm-admin (tags.type = keyword), in the order they were added. */
    public function keywords(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')
            ->withoutGlobalScope('filter')
            ->where('tags.type', 'keyword')
            ->withTimestamps()
            ->orderByPivot('created_at')
            ->orderBy('tags.id');
}

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'product_related',
            'product_id',
            'related_product_id',
        )
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /** Products this bundle consists of (only for is_bundle). */
    public function bundleItems(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_bundle_items', 'bundle_id', 'product_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Products without working files of this kind ("pdf", "source").
     * A bundle has them when it has its own file or when every one of its products does.
     */
    public function scopeMissingAssets(Builder $query, string $kind): Builder
    {
        $ofKind = fn ($q) => $q->where('kind', $kind);

        return $query->whereDoesntHave('assets', $ofKind)
            ->where(fn (Builder $q) => $q
                ->where($q->qualifyColumn('is_bundle'), false)
                ->orWhereDoesntHave('bundleItems')
                ->orWhereHas('bundleItems', fn ($item) => $item->whereDoesntHave('assets', $ofKind)));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeShop(Builder $query): Builder
    {
        return $query->published()->where('is_free', false);
    }

    public function scopeForShop(Builder $query, Shop|int|null $shop = null): Builder
    {
        if ($shop instanceof Shop) {
            return $query->where('shop_id', $shop->id);
        }

        if (is_int($shop)) {
            return $query->where('shop_id', $shop);
        }

        if (app()->bound('currentShop')) {
            return $query->where('shop_id', app('currentShop')->id);
        }

        return $query;
    }

    public function formattedPrice(): string
    {
        return '$' . number_format((float) $this->price, 2);
    }

    /**
     * Short, readable name for the storefront: Etsy-style titles are long lists of
     * keywords ("Lottie Ruffle Glasses Pouch Sewing Pattern PDF, Beginner …").
     */
    public function displayName(bool $english = false): string
    {
        if (! $english && ! \App\Support\Locales::isDefault()) {
            return (string) $this->tr('display_name', $this->displayName(true));
        }

        $source = (string) ($this->attributes['name'] ?? '');
        $parts = preg_split('/\s*[,|:(]\s*|\s+[–—-]\s+/u', $source) ?: [];
        $name = '';

        foreach ($parts as $part) {
            $part = trim(preg_replace('/\s+(PDF|Digital Download)$/i', '', trim($part)));

            if ($part !== '' && ! preg_match('/^(sewing\s+)?patterns?(\s+pdf)?$/i', $part)) {
                $name = $part;
                break;
            }
        }

        return $name !== '' ? $name : $source;
    }

    /** Label "Bestseller": real sales (see catalog:import-sales), threshold in config/shop.php. */
    public function isBestseller(): bool
    {
        return (int) $this->sales_count >= (int) config('shop.bestseller_min_sales', 20);
    }

    public function hasPrice(): bool
    {
        return (float) $this->price > 0;
    }

    public function hasDiscount(): bool
    {
        return $this->hasPrice() && (float) $this->compare_price > (float) $this->price;
    }

    public function formattedComparePrice(): string
    {
        return '$' . number_format((float) $this->compare_price, 2);
    }

    /** Second image for the card hover effect. */
    public function hoverImageMedia(): ?Media
    {
        $images = $this->relationLoaded('media') ? $this->media : $this->media()->get();

        return $images
            ->where('type', 'image')
            ->where('role', 'gallery')
            ->sortBy('sort_order')
            ->first();
    }

    public function etsyUrl(): ?string
    {
        // `link` is kept by smm-admin; the manager's external links still win when set.
        $fromLinks = $this->relationLoaded('externalLinks') || $this->exists
            ? $this->linkOfType('etsy')?->url
            : null;

        return $fromLinks ?: (str_contains((string) $this->link, 'etsy.com') ? $this->link : null);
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
            'advanced', 'hard' => 'Advanced',
            default => ucfirst((string) $this->skill_level),
        };
    }

    public function primaryCategory(): ?Category
    {
        $categories = $this->relationLoaded('categories') ? $this->categories : $this->categories()->get();
        $active = $categories->firstWhere('is_active', true);

        if ($active) {
            return $active;
        }

        return $this->category?->is_active ? $this->category : null;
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

    public static function translationType(): string
    {
        return 'product';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return [
            'name' => ($this->attributes['name'] ?? null),
            'display_name' => $this->displayName(true),
            'short_description' => ($this->attributes['short_description'] ?? null),
            'description' => ($this->attributes['description'] ?? null),
            'meta_title' => ($this->attributes['meta_title'] ?? null),
            'meta_description' => ($this->attributes['meta_description'] ?? null),
        ];
    }
}
