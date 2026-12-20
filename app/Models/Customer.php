<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A buyer on Etsy and/or the site, one per e-mail. Totals are kept by App\Services\Customers. */
class Customer extends Model
{
    protected $fillable = ['email', 'etsy_username', 'name', 'user_id', 'country', 'note'];

    protected function casts(): array
    {
        return [
            'etsy_revenue' => 'decimal:2',
            'site_revenue' => 'decimal:2',
            'revenue' => 'decimal:2',
            'first_order_at' => 'datetime',
            'last_order_at' => 'datetime',
        ];
    }

    public static function normalizeEmail(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email !== '' && str_contains($email, '@') ? mb_substr($email, 0, 191) : null;
    }

    public function etsyOrders(): HasMany
    {
        return $this->hasMany(EtsyOrder::class);
    }

    public function siteOrders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
