<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use App\Support\Locales;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Double opt-in: "please confirm you want the newsletter". */
class NewsletterConfirm extends Notification
{
    public function __construct(private readonly NewsletterSubscriber $subscriber) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shop = config('shop.name');

        return (new MailMessage)
            ->subject(__('One click to join our newsletter — :shop', ['shop' => $shop]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('Almost there!'),
                'lines' => [
                    __('Someone (we hope it was you) asked to get the :shop newsletter at this address.', ['shop' => $shop]),
                    __('Please press the button to say yes. Then we will send you new patterns, sewing tips and a free pattern as a thank-you.'),
                ],
                'button' => __('Yes, sign me up'),
                'url' => Locales::withUrlsIn(app()->getLocale(), fn () => route('newsletter.confirm', $this->subscriber->token)),
                'after' => [
                    __('If you did not ask for this, simply ignore this email — you will not hear from us again.'),
                ],
            ]);
    }
}
