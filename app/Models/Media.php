<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $fillable = [
        'mediable_type',
        'mediable_id',
        'type',
        'role',
        'disk',
        'path',
        'alt',
        'title',
        'sort_order',
        'metadata',
        'original_name',
        'mime_type',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    public function getUrlAttribute(): string
    {
        return $this->publicUrl($this->path);
    }

    public function getThumbUrlAttribute(): string
    {
        return $this->urlFor('thumb');
    }

    public function getCardUrlAttribute(): string
    {
        return $this->urlFor('card');
    }

    public function getDisplayUrlAttribute(): string
    {
        return $this->urlFor('display');
    }

    public function urlFor(string $variant): string
    {
        $variants = $this->metadata['variants'] ?? [];

        if (is_array($variants) && ! empty($variants[$variant]) && $this->variantExists($variants[$variant])) {
            return $this->publicUrl($variants[$variant]);
        }

        // Prefer the next-best generated size over the raw original.
        $fallbackOrder = match ($variant) {
            'thumb' => ['card', 'display'],
            'card' => ['display'],
            default => [],
        };

        foreach ($fallbackOrder as $fallback) {
            if (! empty($variants[$fallback]) && $this->variantExists($variants[$fallback])) {
                return $this->publicUrl($variants[$fallback]);
            }
        }

        return $this->url;
    }

    private function variantExists(string $path): bool
    {
        return $this->disk === 'public' && Storage::disk('public')->exists($path);
    }

    private function publicUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if ($this->disk === 'public') {
            $path = ltrim(str_replace('\\', '/', $path), '/');

            // Files shipped with the site (public/images/…) rather than uploaded to storage.
            if (! Storage::disk('public')->exists($path) && is_file(public_path($path))) {
                return '/'.$path;
            }

            return '/storage/'.$path;
        }

        return Storage::disk($this->disk)->url($path);
    }
}
