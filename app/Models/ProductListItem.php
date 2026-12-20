<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductListItem extends Model
{
    use HasTranslations;
    protected $fillable = [
        'product_id',
        'list_type',
        'content',
        'sort_order',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public static function translationType(): string
    {
        return 'product_list_item';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return ['content' => ($this->attributes['content'] ?? null)];
    }
}
