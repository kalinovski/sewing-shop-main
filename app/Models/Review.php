<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'source',
        'external_id',
        'reviewer_name',
        'rating',
        'body',
        'product_id',
        'product_name',
        'reviewed_at',
        'is_verified',
        'is_featured',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'is_verified' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getMetaAttribute(): string
    {
        $parts = [];

        if ($this->reviewed_at) {
            $parts[] = $this->reviewed_at->format('M Y');
        }

        if ($this->product_name) {
            $parts[] = $this->product_name;
        }

        return implode(' · ', $parts);
    }
}
