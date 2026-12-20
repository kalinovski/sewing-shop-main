<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    public const KIND_PATTERNS = 'patterns';
    public const KIND_GIFT_CARD = 'gift_card';

    protected $fillable = [
        'user_id', 'kind', 'email', 'name', 'status', 'currency', 'subtotal', 'discount',
        'gift_card_amount', 'gift_card_id', 'total',
        'payment_provider', 'payment_reference', 'paid_at', 'meta',
        'privacy_accepted_at', 'digital_consent_at', 'terms_version', 'privacy_version',
        'digital_consent_version', 'consent_locale', 'consent_snapshot', 'confirmation_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'gift_card_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'meta' => 'array',
            'privacy_accepted_at' => 'datetime',
            'digital_consent_at' => 'datetime',
            'consent_snapshot' => 'array',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Order $order) {
            $order->forceFill(['number' => 'SP'.(100000 + $order->id)])->saveQuietly();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(OrderClaim::class)->latest('received_at');
    }

    public function downloadEvents(): HasMany
    {
        return $this->hasMany(DownloadEvent::class);
    }

    /** Both checkout consents were given (needed for the immediate-delivery purchase). */
    public function hasDeliveryConsent(): bool
    {
        return $this->privacy_accepted_at !== null && $this->digital_consent_at !== null;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Gift card used to pay (part of) this order. */
    public function giftCard(): BelongsTo
    {
        return $this->belongsTo(GiftCard::class);
    }

    /** Gift cards bought with this order. */
    public function purchasedGiftCards(): HasMany
    {
        return $this->hasMany(GiftCard::class);
    }

    public function isGiftCardPurchase(): bool
    {
        return $this->kind === self::KIND_GIFT_CARD;
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', self::PAID);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function formattedTotal(): string
    {
        return '$'.number_format((float) $this->total, 2);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PAID => 'Paid',
            self::PENDING => 'Waiting for payment',
            self::CANCELLED => 'Cancelled',
            self::REFUNDED => 'Refunded',
            default => ucfirst($this->status),
        };
    }
}
