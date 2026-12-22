<?php

namespace App\Http\Resources\Manager;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mainImage = $this->mainImageMedia();

        return [
            'id' => $this->id,
            'legacy_id' => $this->legacy_id,
            'shop_id' => $this->shop_id,
            'code' => $this->code,
            'name' => $this->name,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'price' => (float) $this->price,
            'compare_price' => $this->compare_price !== null ? (float) $this->compare_price : null,
            'currency' => $this->currency,
            'skill_level' => $this->skill_level,
            'skill_level_label' => $this->skillLevelLabel(),
            'sew_time' => $this->sew_time,
            'sew_time_label' => \App\Models\Product::SEW_TIMES[$this->sew_time] ?? null,
            'size' => $this->size,
            'size_label' => \App\Models\Product::SIZES[$this->size] ?? null,
            'is_free' => $this->is_free,
            'is_bundle' => $this->is_bundle,
            'collection_id' => $this->collection_id,
            'collection_name' => $this->collection_id ? $this->collection : null,
            'is_published' => $this->is_published,
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'print_formats' => $this->print_formats,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'category_ids' => $this->whenLoaded('categories', fn () => $this->categories->pluck('id')->values()),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'code' => $category->code,
                'name' => $category->name,
            ])->values()),
            'tag_ids' => $this->whenLoaded('tags', fn () => $this->tags->pluck('id')->values()),
            'filter_tags' => $this->whenLoaded('tags', fn () => self::filterTags($this->tags)),
            'keyword_names' => $this->whenLoaded('keywords', fn () => $this->keywords->pluck('name')->values()),
            'keywords_count' => $this->when(isset($this->keywords_count), $this->keywords_count),
            'tags_count' => $this->when(isset($this->tags_count), $this->tags_count),
            'sales' => $this->when(isset($this->sales_units), fn () => [
                'units' => (int) $this->sales_units,
                'revenue' => round((float) $this->sales_revenue, 2),
                'units_30' => (int) $this->sales_units_30,
                'last_sold_at' => $this->last_sold_at,
            ]),
            'shop' => $this->whenLoaded('shop', fn () => $this->shop ? [
                'id' => $this->shop->id,
                'name' => $this->shop->name,
                'code' => $this->shop->code,
                'color' => $this->shop->color,
            ] : null),
            'link' => $this->link,
            'site_url' => route('shop.show', $this->code),
            'main_image' => $mainImage ? [
                'id' => $mainImage->id,
                'url' => $mainImage->url,
                'alt' => $mainImage->alt,
            ] : null,
            'media' => $this->whenLoaded('media', fn () => $this->media
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($item) => (new MediaResource($item))->resolve())
            ),
            'media_count' => $this->when(isset($this->media_count), $this->media_count),
            'assets_counts' => $this->when(isset($this->source_assets_count), fn () => [
                'source' => (int) $this->source_assets_count,
                'pdf' => (int) $this->pdf_assets_count,
                'other' => (int) $this->other_assets_count,
                // Files of the bundle's products, and how many of those products have them.
                'bundle' => $this->is_bundle && $this->relationLoaded('bundleItems') ? [
                    'items' => $this->bundleItems->count(),
                    'source' => (int) $this->bundleItems->sum('source_assets_count'),
                    'pdf' => (int) $this->bundleItems->sum('pdf_assets_count'),
                    'with_source' => $this->bundleItems->where('source_assets_count', '>', 0)->count(),
                    'with_pdf' => $this->bundleItems->where('pdf_assets_count', '>', 0)->count(),
                ] : null,
            ]),
            'etsy_url' => $this->whenLoaded('externalLinks', fn () => $this->linkOfType('etsy')?->url),
            'youtube_url' => $this->whenLoaded('externalLinks', fn () => $this->linkOfType('youtube')?->url),
            'related_product_ids' => $this->whenLoaded('relatedProducts', fn () => $this->relatedProducts->pluck('id')->values()),
            'related_products' => $this->whenLoaded('relatedProducts', fn () => $this->relatedProducts->map(fn ($related) => [
                'id' => $related->id,
                'code' => $related->code,
                'name' => $related->name,
                'main_image' => ($image = $related->mainImageMedia()) ? [
                    'id' => $image->id,
                    'url' => $image->url,
                    'alt' => $image->alt,
                ] : null,
            ])->values()),
        ];
    }

    /** Site filters for the catalog card, in the order of the filter groups. */
    public static function filterTags(\Illuminate\Support\Collection $tags): array
    {
        $order = array_keys(\App\Models\Tag::GROUPS);

        return $tags->sortBy(fn ($tag) => [array_search($tag->group, $order, true) === false ? 99 : array_search($tag->group, $order, true), $tag->name])
            ->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name, 'group' => $tag->group, 'avoidable' => (bool) $tag->avoidable])
            ->values()->all();
    }
}
