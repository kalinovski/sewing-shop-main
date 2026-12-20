<?php

namespace App\Notifications;

use App\Models\OrderClaim;
use App\Models\OrderItem;
use App\Services\Legal\LegalData;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Copy of a withdrawal notice or problem report, sent at once: what was received and when (with time zone). */
class ClaimReceived extends Notification
{
    public function __construct(private readonly OrderClaim $claim) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = app()->getLocale();
        $claim = $this->claim;
        $receivedAt = $claim->received_at->copy()->utc()->translatedFormat('j F Y, H:i').' UTC';
        $items = OrderItem::query()->whereIn('id', (array) $claim->item_ids)->get()
            ->map(fn ($i) => $i->product_name.' — $'.number_format($i->chargedTotal(), 2))->implode('; ');
        $details = collect([
            __('Name: :name', ['name' => $claim->name ?: '—']),
            __('Email: :email', ['email' => $claim->email]),
            $items !== '' ? __('Items: :items', ['items' => $items]) : null,
            $claim->reason ? __('Reason: :reason', ['reason' => __(self::reasons()[$claim->reason] ?? $claim->reason)]) : null,
            $claim->details ? __('Message: :text', ['text' => $claim->details]) : null,
        ])->filter()->implode(' · ');

        $number = $claim->order_number ?: '—';
        $lines = $claim->kind === OrderClaim::WITHDRAWAL
            ? [LegalData::line('withdrawal_receipt', $locale, ['order_number' => $number, 'received_at' => $receivedAt, 'withdrawal_details' => $details])]
            : [
                __('We received your message about order :number on :date.', ['number' => $number, 'date' => $receivedAt]),
                $details,
                __('We will look into it and reply by email.'),
            ];

        return (new MailMessage)
            ->subject(__('We received your notice — order :number', ['number' => $number]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('We received your notice'),
                'lines' => $lines,
                'after' => [__('Questions? Write to :email.', ['email' => LegalData::value('email', 'en') ?: config('mail.from.address')])],
            ]);
    }

    /** Problem types a customer can choose (stored as keys, shown translated). */
    public static function reasons(): array
    {
        return [
            'duplicate' => 'I bought the same pattern twice',
            'damaged' => 'A file is missing or damaged',
            'not_as_described' => 'The pattern is different from its description',
            'cannot_download' => 'I cannot download my files',
            'other' => 'Something else',
        ];
    }
}
