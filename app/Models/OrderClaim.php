<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's withdrawal notice or problem report, with its history.
 * kind: withdrawal | problem | official (formal claim under Kazakh law: reasoned answer within 10 days).
 */
class OrderClaim extends Model
{
    public const WITHDRAWAL = 'withdrawal';
    public const PROBLEM = 'problem';
    public const OFFICIAL = 'official';

    public const RECEIVED = 'received';
    public const UNDER_REVIEW = 'under_review';
    public const REFUNDED = 'refunded';
    public const REFUND_FAILED = 'refund_failed';
    public const RESOLVED = 'resolved';
    public const REJECTED = 'rejected';

    protected $fillable = [
        'order_id', 'user_id', 'kind', 'status', 'name', 'email', 'order_number', 'item_ids', 'amount',
        'reason', 'details', 'locale', 'received_at', 'receipt_sent_at', 'due_at', 'answered_at',
        'refund_reference', 'automatic', 'history', 'admin_note', 'ip',
    ];

    protected function casts(): array
    {
        return [
            'item_ids' => 'array',
            'history' => 'array',
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
            'receipt_sent_at' => 'datetime',
            'due_at' => 'datetime',
            'answered_at' => 'datetime',
            'automatic' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Adds a line to the history (UTC time, what happened, who). */
    public function log(string $event, ?string $note = null, ?string $by = null): void
    {
        $history = $this->history ?? [];
        $history[] = ['at' => now()->utc()->toIso8601String(), 'event' => $event, 'note' => $note, 'by' => $by];
        $this->history = $history;
        $this->save();
    }
}
