<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    public const ACTIVE = 'active';
    /** Withdrawal accepted, refund in progress: files are not handed out. */
    public const WITHDRAWING = 'withdrawing';
    public const REFUNDED = 'refunded';

    protected $fillable = ['order_id', 'product_id', 'product_name', 'price', 'status', 'paid_amount', 'gift_card_share', 'refunded_at'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'gift_card_share' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function downloadEvents(): HasMany
    {
        return $this->hasMany(DownloadEvent::class);
    }

    public function formattedPrice(): string
    {
        return '$'.number_format((float) $this->price, 2);
    }

    /** What was really paid for this line (after discounts), card share included. */
    public function chargedTotal(): float
    {
        return round((float) ($this->paid_amount ?? $this->price) + (float) $this->gift_card_share, 2);
    }

    /** The PDFs the customer gets for this line (the pattern's "PDF files" in the manager). */
    public function pdfs(): Collection
    {
        if (! $this->product_id) {
            return new Collection;
        }

        return ProductAsset::query()->where('product_id', $this->product_id)->where('kind', 'pdf')
            ->orderBy('original_name')->get();
    }

    /** Has real file content of this line been sent (not just a link opened)? */
    public function downloadStarted(): bool
    {
        return $this->downloadEvents()->where('bytes_sent', '>', 0)->exists();
    }

    public function isActive(): bool
    {
        return ($this->status ?? self::ACTIVE) === self::ACTIVE;
    }
}
