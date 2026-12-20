<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A payout Etsy sent to the seller (Payoneer / bank): money actually received, after all Etsy fees. */
class EtsyPayout extends Model
{
    protected $fillable = [
        'shop_id', 'mail_account', 'imap_uid', 'email_message_id', 'payout_date', 'email_datetime',
        'currency', 'amount', 'destination', 'raw_subject',
    ];

    protected function casts(): array
    {
        return [
            'payout_date' => 'date',
            'email_datetime' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}
