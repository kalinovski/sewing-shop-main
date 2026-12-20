<?php

namespace App\Services\Legal;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The two checkout consents (personal data; immediate delivery and the end of the right of
 * withdrawal once downloading starts), shown in the shop's language with EN / RU / KK
 * versions in the same block, checked on the server and kept with the order.
 */
class CheckoutConsents
{
    /** Languages the consent block can show: the shop's own plus the official EN / RU / KK. */
    public static function languages(): array
    {
        $store = app()->getLocale();
        $langs = [$store => \App\Support\Locales::all()[$store] ?? $store];

        return $langs + LegalData::LOCALES;
    }

    /**
     * All texts of the block in one language. Official languages use the brief's wording;
     * other shop languages use the translation of the English wording.
     */
    public static function texts(string $lang, User $user, string $total): array
    {
        $official = array_key_exists($lang, LegalData::LOCALES);
        $t = fn (string $key) => $official
            ? LegalData::texts($lang)['ui'][$key]
            : self::translated(LegalData::texts('en')['ui'][$key], $lang);
        $docLang = $official ? $lang : 'en';
        $extra = [
            'customer_full_name' => $user->name,
            'total_price' => $total,
        ];

        $link = fn (string $doc, string $text) => '<a href="'.e(\App\Http\Controllers\LegalController::url($doc, $docLang)).'" target="_blank" rel="noopener">'.e($text).'</a>';
        $termsTitle = LegalData::texts($docLang)['terms']['title'];
        $privacyTitle = LegalData::texts($docLang)['privacy']['title'];

        return [
            'privacy' => self::linkTitle(LegalData::fill($t('consent_privacy'), $docLang, $extra), $privacyTitle, $link('privacy', $privacyTitle), $lang),
            'digital' => LegalData::fill($t('consent_digital'), $docLang, $extra),
            'show_full' => e($t('show_full_consent')),
            'full_title' => e($t('full_consent_title')),
            'full' => LegalData::fill($t('full_consent'), $docLang, $extra),
            'accept' => self::linkTitle(LegalData::fill($t('accept_terms'), $docLang, $extra), $termsTitle, $link('terms', $termsTitle), $lang),
            'pay' => LegalData::fill($t('pay'), $docLang, $extra),
            'error_privacy' => e($t('error_privacy')),
            'error_digital' => e($t('error_digital')),
            'warning' => e($t('warning')),
            'refund_link' => '<a href="'.e(\App\Http\Controllers\LegalController::url('terms', $docLang, 'refunds')).'" target="_blank" rel="noopener">'.e($t('refund_link')).'</a>',
        ];
    }

    /** The shop-language version of an English legal line (machine translation, lang/{locale}.json). */
    public static function translated(string $english, string $lang): string
    {
        return __($english, [], $lang);
    }

    /** Turns the document title inside a sentence into a link (official wording); otherwise adds the link after it. */
    protected static function linkTitle(string $html, string $title, string $linkHtml, string $lang): string
    {
        $escaped = e($title);
        if (str_contains($html, $escaped)) {
            return preg_replace('/'.preg_quote($escaped, '/').'/u', $linkHtml, $html, 1);
        }
        // Russian/Kazakh sentences use the title in another grammatical case: link the closest words.
        foreach (['Политике обработки персональных данных', 'Условия продажи', 'Дербес деректерді өңдеу саясатына', 'Сату шарттарын'] as $phrase) {
            if (str_contains($html, $phrase)) {
                return preg_replace('/'.preg_quote($phrase, '/').'/u', strtr($linkHtml, [$escaped => $phrase]), $html, 1);
            }
        }

        // Translated sentence where the title is declined differently: the whole sentence is the link.
        return preg_replace('/^<a href="([^"]+)"[^>]*>.*<\/a>$/su', '<a href="$1" target="_blank" rel="noopener">'.$html.'</a>', $linkHtml);
    }

    /** Changes when anything the customer agreed to changes: name, lines and prices, versions. */
    public static function fingerprint(User $user, Collection $products): string
    {
        return sha1(implode('|', [
            $user->name,
            $products->map(fn ($p) => $p->id.':'.$p->price)->sort()->implode(','),
            LegalData::version('terms'),
            LegalData::version('privacy'),
            LegalData::version('consent'),
        ]));
    }

    /** Fills the consent columns of a new order and keeps the accepted texts. */
    public static function record(Order $order, Request $request, User $user, string $lang, string $total): void
    {
        $versions = LegalData::rememberVersions();
        $now = now()->utc();
        $shown = self::texts($lang, $user, $total);
        $english = self::texts('en', $user, $total);
        $plain = fn (array $t) => collect($t)->only(['privacy', 'digital', 'full', 'accept', 'warning'])->map(fn ($h) => trim(html_entity_decode(strip_tags($h), ENT_QUOTES)))->all();

        $order->forceFill([
            'privacy_accepted_at' => $now,
            'digital_consent_at' => $now,
            'terms_version' => $versions['terms'],
            'privacy_version' => $versions['privacy'],
            'digital_consent_version' => $versions['consent'],
            'consent_locale' => $lang,
            'consent_snapshot' => [
                'accepted_at_utc' => $now->toIso8601String(),
                'ticked_at_client' => [
                    'privacy' => $request->input('privacy_ticked_at'),
                    'digital' => $request->input('digital_ticked_at'),
                ],
                'shown_language' => $lang,
                'shown' => $plain($shown),
                'english' => $plain($english),
                'versions' => $versions,
                'customer_name' => $user->name,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ],
        ])->save();
    }
}
