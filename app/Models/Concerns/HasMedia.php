<?php

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

trait HasMedia
{
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable')->orderBy('sort_order');
    }

    public function mainImage(): MorphMany
    {
        return $this->media()->where('role', 'main');
    }

    public function galleryImages(): MorphMany
    {
        return $this->media()->where('role', 'gallery');
    }
}
