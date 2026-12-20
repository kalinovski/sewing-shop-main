<?php

namespace App\Notifications;

use App\Support\Locales;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Password reset letter in the same style as the other shop emails. */
class ResetPasswordLink extends ResetPassword
{
    /** Absolute link built in one go (url(route(…, false)) would repeat a /de prefix). */
    protected function resetUrl($notifiable)
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    public function toMail($notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
        $shop = config('shop.name');

        return (new MailMessage)
            ->subject(__('Choose a new password — :shop', ['shop' => $shop]))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => __('Hello, :name!', ['name' => $notifiable->name]),
                'lines' => [__('Someone (we hope it was you) asked to change the password for your :shop account.', ['shop' => $shop])],
                'button' => __('Choose a new password'),
                'url' => Locales::withUrlsIn(app()->getLocale(), fn () => $this->resetUrl($notifiable)),
                'after' => [
                    __('The button works for :minutes minutes.', ['minutes' => $minutes]),
                    __('If you did not ask for this, simply ignore this email — your password stays the same.'),
                ],
            ]);
    }
}
