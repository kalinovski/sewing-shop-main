<?php

namespace App\Notifications;

use App\Models\NewsletterSubscriber;
use App\Support\Locales;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;

/** Sent once the subscription is confirmed: thank-you and the free pattern. */
class NewsletterWelcome extends Notification
{
    public function __construct(private readonly NewsletterSubscriber $subscriber) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = app()->getLocale();
        $unsubscribe = Locales::withUrlsIn($locale, fn () => $this->subscriber->unsubscribeUrl());
        $shop = config('shop.name');

        return (new MailMessage)
            ->subject(__('Welcome! Your free pattern is inside — :shop', ['shop' => $shop]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('Welcome to the studio!'),
                'lines' => [
                    __('Thank you for joining the :shop newsletter.', ['shop' => $shop]),
                    __('As promised, here is a free pattern to start with. Every pattern has clear step-by-step photos and a video, so you are never on your own.'),
                ],
                'button' => __('Get my free pattern'),
                'url' => Locales::withUrlsIn($locale, fn () => route('free-patterns.index')),
                'after' => [
                    __('We write about once a week: new patterns, gentle tutorials and the odd sale. Never spam.'),
                ],
                'unsubscribeUrl' => $unsubscribe,
            ])
            // Lets Gmail, Apple Mail etc. show their own "Unsubscribe" button (RFC 8058 one-click).
            ->withSymfonyMessage(function (Email $message) use ($unsubscribe) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribe.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}
