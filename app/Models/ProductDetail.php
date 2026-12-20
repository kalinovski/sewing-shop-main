<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductDetail extends Model
{
    use HasTranslations;
    protected $fillable = [
        'product_id',
        'icon',
        'label',
        'value',
        'sort_order',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function translationType(): string
    {
        return 'product_detail';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return ['label' => ($this->attributes['label'] ?? null), 'value' => ($this->attributes['value'] ?? null)];
    }
}
