<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ExternalLink extends Model
{
    protected $fillable = [
        'linkable_type',
        'linkable_id',
        'type',
        'label',
        'url',
        'sort_order',
    ];

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }
}
