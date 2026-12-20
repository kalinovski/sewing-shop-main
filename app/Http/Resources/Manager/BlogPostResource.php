<?php

namespace App\Http\Resources\Manager;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\BlogPost */
class BlogPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mainImage = $this->mainImageMedia();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'body' => $this->body,
            'blog_category_id' => $this->blog_category_id,
            'read_time_minutes' => $this->read_time_minutes,
            'is_published' => $this->is_published,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'code' => $this->category->code,
                'name' => $this->category->name,
            ] : null),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'code' => $tag->code,
                'name' => $tag->name,
            ])->values()),
            'tag_names' => $this->whenLoaded('tags', fn () => $this->tags->pluck('name')->values()),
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
            'video_urls' => $this->whenLoaded('externalLinks', fn () => $this->externalLinks
                ->where('type', 'youtube')
                ->pluck('url')
                ->values()
            ),
        ];
    }
}
