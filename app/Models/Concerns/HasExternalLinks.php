<?php

namespace App\Models\Concerns;

use App\Models\ExternalLink;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasExternalLinks
{
    public function externalLinks(): MorphMany
    {
        return $this->morphMany(ExternalLink::class, 'linkable')->orderBy('sort_order');
    }

    public function linkOfType(string $type): ?ExternalLink
    {
        return $this->externalLinks->firstWhere('type', $type);
    }
}
