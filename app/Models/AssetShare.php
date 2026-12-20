<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A temporary download link to private pattern PDFs, given to a buyer who could not download from Etsy.
 * Works until expires_at and for max_downloads downloads; several files go out as one zip.
 */
class AssetShare extends Model
{
    protected $fillable = [
        'token',
        'slug',
        'product_id',
        'asset_ids',
        'zip_path',
        'file_name',
        'max_downloads',
        'downloads',
        'expires_at',
        'last_downloaded_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'asset_ids' => 'array',
            'max_downloads' => 'integer',
            'downloads' => 'integer',
            'expires_at' => 'datetime',
            'last_downloaded_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** The PDFs behind the link that still exist, in the order chosen. */
    public function assets(): Collection
    {
        $assets = ProductAsset::query()
            ->where('product_id', $this->product_id)
            ->where('kind', 'pdf')
            ->whereKey($this->asset_ids ?? [])
            ->get()
            ->keyBy('id');

        return collect($this->asset_ids ?? [])->map(fn ($id) => $assets->get($id))->filter()->values();
    }

    /**
     * The address given to the buyer: the first words of the product name, the key as a parameter.
     * The words are kept with the link, so renaming the product does not break links already sent.
     */
    public function url(): string
    {
        return route('file-link.show', ['code' => $this->slug, 'key' => $this->token]);
    }

    public function downloadUrl(): string
    {
        return route('file-link.download', ['code' => $this->slug, 'key' => $this->token]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsedUp(): bool
    {
        return $this->downloads >= $this->max_downloads;
    }

    public function downloadsLeft(): int
    {
        return max(0, $this->max_downloads - $this->downloads);
    }

    /** Links that no longer work: their zips can go. */
    public function scopeFinished(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('expires_at', '<=', now())->orWhereColumn('downloads', '>=', 'max_downloads'));
    }
}
