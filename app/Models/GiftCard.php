<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GiftCard extends Model
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const DISABLED = 'disabled';

    protected $fillable = [
        'code', 'initial_amount', 'balance', 'currency', 'status', 'order_id', 'purchaser_id',
        'recipient_name', 'recipient_email', 'sender_name', 'message', 'delivered_at', 'expires_at', 'locale',
    ];

    protected function casts(): array
    {
        return [
            'initial_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'delivered_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function purchaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchaser_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(GiftCardTransaction::class)->latest('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Can pay for something right now. */
    public function isUsable(): bool
    {
        return $this->status === self::ACTIVE && ! $this->isExpired() && (float) $this->balance > 0;
    }

    /** Why it can't be used, in words for the customer (null when it can). */
    public function problem(): ?string
    {
        return match (true) {
            $this->status === self::PENDING => 'This gift card is not paid for yet.',
            $this->status === self::DISABLED => 'This gift card has been switched off. Please contact us.',
            $this->isExpired() => __('This gift card expired on :date.', ['date' => $this->expires_at->translatedFormat('j F Y')]),
            (float) $this->balance <= 0 => 'This gift card has been used up — its balance is $0.00.',
            default => null,
        };
    }

    public function maskedCode(): string
    {
        return '••••-••••-••••-'.substr($this->code, -4);
    }

    public static function money(float|string $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }
}
