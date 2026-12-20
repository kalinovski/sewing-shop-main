<?php

namespace App\Notifications;

use App\Models\GiftCard;
use App\Support\Locales;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The gift card itself: amount, code, the sender's message and how to use it. */
class GiftCardDelivery extends Notification
{
    public function __construct(private readonly GiftCard $card) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Written in the language the card was bought in (the recipient has no account to ask). */
    public function toMail(object $notifiable): MailMessage
    {
        $from = $this->card->sender_name ?: null;
        $amount = GiftCard::money($this->card->initial_amount);
        $shop = config('shop.name');

        return (new MailMessage)
            ->subject($from
                ? __(':from sent you a :amount gift card — :shop', ['from' => $from, 'amount' => $amount, 'shop' => $shop])
                : __('You have received a :amount gift card — :shop', ['amount' => $amount, 'shop' => $shop]))
            ->view(['emails.gift-card', 'emails.gift-card-text'], [
                'card' => $this->card,
                'amount' => $amount,
                'from' => $from,
                'shopUrl' => Locales::withUrlsIn(app()->getLocale(), fn () => route('home')),
            ]);
    }
}
