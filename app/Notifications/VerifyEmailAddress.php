<?php

namespace App\Notifications;

use App\Support\Locales;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * "Please confirm your email" letter in the shop's own large, plain style.
 * The link works in any browser for 24 hours (config shop.verify_email_expire)
 * and signs the customer in, so it also works on another device.
 */
class VerifyEmailAddress extends VerifyEmail
{
    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(config('shop.verify_email_expire', 1440)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }

    public function toMail($notifiable): MailMessage
    {
        $hours = intdiv(config('shop.verify_email_expire', 1440), 60);
        $shop = config('shop.name');

        return (new MailMessage)
            ->subject(__('Please confirm your email — :shop', ['shop' => $shop]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('Hello, :name!', ['name' => $notifiable->name]),
                'lines' => [
                    __('Thank you for joining :shop.', ['shop' => $shop]),
                    __('Please press the button below to confirm that this is your email address. We send your pattern files and receipts here, so it matters that it is right.'),
                ],
                'button' => __('Confirm my email'),
                'url' => Locales::withUrlsIn(app()->getLocale(), fn () => $this->verificationUrl($notifiable)),
                'after' => [
                    __('The button works for :hours hours. If it has run out, sign in and press “Send the email again”.', ['hours' => $hours]),
                    __('If you did not create an account, simply ignore this email — nothing will happen.'),
                ],
            ]);
    }
}
