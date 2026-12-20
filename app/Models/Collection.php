<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A product collection (a named series of patterns), picked in the product form.
 * Products also keep the name in products.collection, which smm-admin reads.
 * The storefront shows it at /collection/{code}; the code follows the name.
 */
class Collection extends Model
{
    use HasTranslations;
    protected $fillable = ['name', 'code', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Collection $collection) {
            if ($collection->isDirty('name') || ! $collection->code) {
                $collection->code = static::uniqueCode($collection->name, $collection->id);
            }
        });
    }

    public static function uniqueCode(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'collection';
        $code = $base;
        for ($i = 2; static::query()->where('code', $code)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $code = $base.'-'.$i;
        }

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public static function translationType(): string
    {
        return 'collection';
    }

    /** Storefront texts that are translated into other languages (see HasTranslations). */
    public function translatableSources(): array
    {
        return ['name' => ($this->attributes['name'] ?? null)];
    }
}
