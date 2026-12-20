<?php

namespace App\Models;

use App\Models\Concerns\HasExternalLinks;
use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Page extends Model
{
    use HasExternalLinks;
    use HasMedia;

    protected $fillable = [
        'code',
        'title',
        'excerpt',
        'body',
        'blocks',
        'template',
        'is_published',
        'meta_title',
        'meta_description',
        'sort_order',
    ];

    /**
     * Storefront pages that have their own design template. Each has a record here so it can be
     * found and managed in the admin; while its body is empty the site shows the template.
     */
    public const SITE_PAGES = [
        'learn' => 'learn.index',
        'about' => 'pages.about',
        'contact' => 'pages.contact',
        'commercial-license' => 'pages.commercial-license',
        'faq' => 'pages.faq',
    ];

    public function isSitePage(): bool
    {
        return array_key_exists($this->code, self::SITE_PAGES);
    }

    /** Address of the page on the site (English). */
    public function publicUrl(): string
    {
        return $this->code === 'learn' ? route('learn.index') : route('pages.show', $this->code);
    }

    /** Built with the block editor: the site shows the blocks. */
    public function hasBlocks(): bool
    {
        return ! empty($this->blocks);
    }

    /** Body set in the admin; when empty, a site page keeps its design template. */
    public function hasBody(): bool
    {
        return trim(strip_tags((string) $this->body, '<img><iframe><video>')) !== '';
    }

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'blocks' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function mainImageMedia(): ?Media
    {
        return $this->relationLoaded('media')
            ? $this->media->firstWhere('role', 'main')
            : $this->media()->where('role', 'main')->first();
    }
}
