<?php

namespace App\Services;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterConfirm;
use App\Notifications\NewsletterWelcome;
use App\Support\Locales;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Newsletter sign-up with double opt-in: a new address gets a "please confirm"
 * letter and becomes active only after the link in it is pressed. A signed-in
 * customer with an already confirmed account email is let straight in.
 */
class Newsletter
{
    /** Don't send another confirmation letter to the same address sooner than this. */
    private const RESEND_AFTER_MINUTES = 5;

    /** @return 'active'|'pending' what the visitor should be told */
    public function subscribe(string $email, ?string $source, ?string $ip, ?User $user = null): string
    {
        $email = Str::lower(trim($email));
        $subscriber = NewsletterSubscriber::findByEmail($email)
            ?? new NewsletterSubscriber(['email' => $email, 'status' => NewsletterSubscriber::PENDING]);

        if ($subscriber->isActive()) {
            return 'active';
        }

        // Letters go out in the language of the page where they subscribed (or of the account).
        $subscriber->fill(['source' => $source, 'ip_address' => $ip, 'locale' => $user?->locale ?? app()->getLocale()]);
        if ($user && $user->email === $email) {
            $subscriber->user_id = $user->id;
        }

        // The account email is already proven, so no second confirmation is needed.
        if ($user && $user->email === $email && $user->hasVerifiedEmail()) {
            $subscriber->save();
            $subscriber->activate();
            $this->welcome($subscriber);

            return 'active';
        }

        $subscriber->status = NewsletterSubscriber::PENDING;
        $recentlySent = $subscriber->confirmation_sent_at?->gt(now()->subMinutes(self::RESEND_AFTER_MINUTES));
        $subscriber->save();

        if (! $recentlySent) {
            Notification::route('mail', $subscriber->email)
                ->notify((new NewsletterConfirm($subscriber))->locale(Locales::valid($subscriber->locale)));
            $subscriber->forceFill(['confirmation_sent_at' => now()])->save();
        }

        return 'pending';
    }

    /** The link from the confirmation letter. */
    public function confirm(NewsletterSubscriber $subscriber): void
    {
        if ($subscriber->isActive()) {
            return;
        }

        $subscriber->activate();
        $this->welcome($subscriber);
    }

    /** Signed-in customer turning the newsletter on or off in account settings. */
    public function forUser(User $user): ?NewsletterSubscriber
    {
        return NewsletterSubscriber::findByEmail($user->email);
    }

    private function welcome(NewsletterSubscriber $subscriber): void
    {
        Notification::route('mail', $subscriber->email)
            ->notify((new NewsletterWelcome($subscriber))->locale(Locales::valid($subscriber->locale)));
    }
}
