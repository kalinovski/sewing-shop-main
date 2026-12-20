<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\Legal\LegalData;
use App\Support\Locales;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Your order is confirmed", sent once the payment is confirmed: the order, the immediate-delivery
 * confirmation and a copy of the accepted contract as an attachment. No files are attached and no
 * download starts: the button opens the order.
 */
class OrderConfirmed extends Notification
{
    public function __construct(private readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = app()->getLocale();
        $order = $this->order->loadMissing('items');
        $total = '$'.number_format((float) $order->total, 2).' USD';
        $summary = $order->items->map(fn ($i) => $i->product_name.' — $'.number_format($i->chargedTotal(), 2))->implode('; ')
            .' · '.$order->created_at->copy()->utc()->translatedFormat('j F Y');
        $url = Locales::withUrlsIn($locale, fn () => route('account.order', $order));

        $body = LegalData::line('email_body', $locale, [
            'order_number' => $order->number,
            'order_summary' => $summary,
            'total_price' => $total,
            'order_url' => $url,
        ]);

        return (new MailMessage)
            ->subject(LegalData::line('email_subject', $locale, ['order_number' => $order->number]).' — '.config('shop.name'))
            ->view(['emails.action', 'emails.action-text'], [
                'heading' => LegalData::line('email_subject', $locale, ['order_number' => $order->number]),
                'lines' => preg_split('/(?<=[.!?])\s+(?=\S)/u', $body),
                'button' => __('Open my order'),
                'url' => $url,
            ])
            ->attachData(self::contractHtml($order), 'contract-'.$order->number.'.html', ['mime' => 'text/html']);
    }

    /** The contract copy: Terms as accepted (that version's seller details) in the language of the consents. */
    public static function contractHtml(Order $order): string
    {
        $order->loadMissing('items');
        $lang = array_key_exists((string) $order->consent_locale, LegalData::LOCALES) ? $order->consent_locale : 'en';
        $terms = LegalData::withValues(LegalData::versionValues('terms', $order->terms_version), fn () => LegalData::document('terms', $lang));

        return view('legal.contract', [
            'order' => $order,
            'lang' => $lang,
            'terms' => $terms,
            'fullTitle' => LegalData::line('full_consent_title', (string) ($order->consent_locale ?: 'en')),
        ])->render();
    }
}
