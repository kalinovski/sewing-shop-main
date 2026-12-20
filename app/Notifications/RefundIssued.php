<?php

namespace App\Notifications;

use App\Models\OrderClaim;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** The refund of withdrawn lines has been made (sent only after the provider confirmed it). */
class RefundIssued extends Notification
{
    public function __construct(private readonly OrderClaim $claim, private readonly Collection $items, private readonly float $amount) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $number = $this->claim->order_number;

        return (new MailMessage)
            ->subject(__('Refund for order :number', ['number' => $number]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('Your money is on its way back'),
                'lines' => [
                    __('We have refunded :amount for :items (order :number) to your original payment method.', [
                        'amount' => '$'.number_format($this->amount, 2),
                        'items' => $this->items->pluck('product_name')->implode(', '),
                        'number' => $number,
                    ]),
                    __('Depending on your bank, it can take a few days to show on your statement. A gift card share goes back to the gift card.'),
                ],
            ]);
    }
}
