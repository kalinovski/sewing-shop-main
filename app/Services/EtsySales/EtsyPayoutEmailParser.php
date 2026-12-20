<?php

namespace App\Services\EtsySales;

use Carbon\Carbon;

/**
 * Parses Etsy payout e-mails from support@etsy.com:
 * subject "Ваши денежные средства в размере USD 267.30 USD уже в пути!" (or the English "Your funds … are on the way"),
 * body "Дата выплаты: December 14, 2026" and "…на ваш кошелек Payoneer…".
 */
class EtsyPayoutEmailParser
{
    /**
     * @return array{amount: float, currency: string, payout_date: Carbon, destination: ?string}|null null when it is not a payout e-mail
     */
    public function parse(string $subject, string $html, ?Carbon $emailDate): ?array
    {
        if (! preg_match('/уже в пути|on (?:the|its|their) way/iu', $subject)) {
            return null;
        }

        $text = $this->text($html);

        $money = $this->money($subject) ?? $this->money($text);
        if ($money === null) {
            return null;
        }

        $date = null;
        if (preg_match('/(?:Дата выплаты|Deposit date|Payment date)\s*:\s*([A-Za-z]+ \d{1,2}, \d{4}|\d{1,2}[.\/]\d{1,2}[.\/]\d{4}|\d{4}-\d{2}-\d{2})/u', $text, $m)) {
            try {
                $date = Carbon::parse($m[1])->startOfDay();
            } catch (\Throwable) {
                $date = null;
            }
        }
        $date ??= $emailDate?->copy()->timezone((string) config('services.etsy.stats_timezone', 'UTC'))->startOfDay();
        if ($date === null) {
            return null;
        }

        $destination = null;
        if (preg_match('/Payoneer/i', $text)) {
            $destination = 'Payoneer';
        } elseif (preg_match('/банковский счет|банковский счёт|bank account/iu', $text)) {
            $destination = 'Банк';
        }

        return [...$money, 'payout_date' => $date, 'destination' => $destination];
    }

    /** @return array{amount: float, currency: string}|null */
    private function money(string $text): ?array
    {
        // "USD 267.30", "USD 1,267.30", "267,30 USD", "$267.30"
        if (preg_match('/\b([A-Z]{3})\s*([\d\s.,]*\d)/u', $text, $m) && $this->amount($m[2]) !== null) {
            return ['currency' => $m[1], 'amount' => $this->amount($m[2])];
        }
        if (preg_match('/([\d\s.,]*\d)\s*([A-Z]{3})\b/u', $text, $m) && $this->amount($m[1]) !== null) {
            return ['currency' => $m[2], 'amount' => $this->amount($m[1])];
        }
        if (preg_match('/\$\s*([\d.,]*\d)/u', $text, $m) && $this->amount($m[1]) !== null) {
            return ['currency' => 'USD', 'amount' => $this->amount($m[1])];
        }

        return null;
    }

    private function amount(string $raw): ?float
    {
        $s = preg_replace('/\s+/u', '', $raw) ?? $raw;
        // The last separator followed by 1–2 digits is the decimal one; the others group thousands.
        if (preg_match('/^(.*)[.,](\d{1,2})$/', $s, $m)) {
            $s = preg_replace('/[.,]/', '', $m[1]).'.'.$m[2];
        } else {
            $s = preg_replace('/[.,]/', '', $s);
        }

        return is_numeric($s) && (float) $s > 0 ? round((float) $s, 2) : null;
    }

    private function text(string $html): string
    {
        $html = preg_replace('#<(style|script)[^>]*>.*?</\1>#si', ' ', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>|</(p|div|tr|td|h\d)>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? $text;
    }
}
