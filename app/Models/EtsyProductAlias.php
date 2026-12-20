<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EtsyProductAlias extends Model
{
    protected $fillable = ['shop_id', 'name', 'name_hash', 'product_id'];

    public static function hash(string $name): string
    {
        return sha1(mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name)));
    }

    public static function remember(?int $shopId, string $name, int $productId): void
    {
        static::query()->updateOrCreate(
            ['shop_id' => $shopId, 'name_hash' => static::hash($name)],
            ['name' => mb_substr($name, 0, 255), 'product_id' => $productId],
        );
    }
}
