<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EtsyOrder extends Model
{
    protected $fillable = [
        'shop_id', 'mail_account', 'imap_uid', 'email_message_id', 'etsy_order_id',
        'order_datetime', 'email_datetime', 'currency', 'order_total', 'original_total',
        'discount_amount', 'discount_code', 'tax_amount', 'buyer_email', 'buyer_username', 'raw_subject',
    ];

    protected function casts(): array
    {
        return [
            'order_datetime' => 'datetime',
            'email_datetime' => 'datetime',
            'order_total' => 'decimal:2',
            'original_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(EtsyOrderItem::class, 'order_id');
    }

    /** Sales tax / VAT on top of the price: total = (price − discount) + tax. */
    public static function taxFrom(?float $orderTotal, ?float $originalTotal, ?float $discount): ?float
    {
        if ($orderTotal === null || $originalTotal === null) {
            return null;
        }

        return max(0.0, round($orderTotal - ($originalTotal - ($discount ?? 0.0)), 2));
    }
}
