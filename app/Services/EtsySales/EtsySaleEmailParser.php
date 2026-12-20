<?php

namespace App\Services\EtsySales;

use Carbon\Carbon;
use DOMDocument;
use DOMXPath;

/**
 * Parses Etsy seller sale / order confirmation emails into structured data.
 *
 * Verified against Russian-locale seller confirmations (docs/*.eml), e.g.:
 * Subject: «Подтверждение заказа Etsy для: USD 10.08 от: buyer (3966077088)»
 * Body labels: Номер вашего заказа, Магазин, Изделие, Количество, Цена изделия,
 * Общая сумма заказа. English templates remain as fallback.
 */
class EtsySaleEmailParser
{
    /**
     * @return array{
     *   is_sale: bool,
     *   etsy_order_id: ?string,
     *   order_datetime: ?Carbon,
     *   currency: string,
     *   order_total: ?float,
     *   original_total: ?float,
     *   discount_amount: ?float,
     *   discount_code: ?string,
     *   shop_name: ?string,
     *   items: list<array{
     *     product_name: string,
     *     quantity: int,
     *     unit_price: ?float,
     *     line_total: ?float,
     *     etsy_listing_id: ?string
     *   }>
     * }
     */
    public function parse(string $subject, string $htmlOrText, ?Carbon $emailDatetime = null): array
    {
        $subject = trim($subject);
        $raw = $htmlOrText;
        $text = $this->toPlainText($raw);
        $isSale = $this->looksLikeSaleEmail($subject, $text, $raw);

        $orderId = $this->extractOrderId($subject, $text, $raw);
        $pricing = $this->extractPricingBreakdown($subject, $text, $raw);
        $orderTotal = $pricing['order_total'] ?? $this->extractOrderTotal($subject, $text, $raw);
        $currency = $this->extractCurrency($subject, $text, $raw, $orderTotal);
        $orderDatetime = $this->extractOrderDatetime($text, $raw) ?? $emailDatetime;
        $shopName = $this->extractShopName($subject, $text, $raw);
        $items = $this->extractItems($text, $raw);

        if ($items === [] && $isSale) {
            $fallbackName = $this->guessSingleProductName($text);
            if ($fallbackName) {
                $items[] = [
                    'product_name' => $fallbackName,
                    'quantity' => 1,
                    'unit_price' => $orderTotal,
                    'line_total' => $orderTotal,
                    'etsy_listing_id' => null,
                ];
            }
        }

        return [
            'is_sale' => $isSale,
            'etsy_order_id' => $orderId,
            'order_datetime' => $orderDatetime,
            'currency' => $currency,
            'order_total' => $orderTotal,
            'original_total' => $pricing['original_total'],
            'discount_amount' => $pricing['discount_amount'],
            'discount_code' => $pricing['discount_code'],
            'shop_name' => $shopName,
            'buyer_email' => $this->extractBuyerEmail($text, $raw),
            'buyer_username' => $this->extractBuyerUsername($text, $raw),
            'items' => $items,
        ];
    }

    /**
     * Buyer's e-mail from the «Связь с покупателем» / «Contact the buyer» block
     * («Электронная почта x@y» / «Email x@y»); falls back to the first non-Etsy address.
     */
    protected function extractBuyerEmail(string $text, string $raw): ?string
    {
        $email = '[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}';

        foreach ([$text, html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8')] as $hay) {
            if (preg_match('/(?:Электронная\s+почта|E-?mail(?:\s+address)?)\s*:?\s*('.$email.')/iu', $hay, $m)) {
                return mb_strtolower($m[1]);
            }
        }

        if (preg_match_all('/'.$email.'/i', $text.' '.$raw, $all)) {
            foreach ($all[0] as $candidate) {
                $candidate = mb_strtolower($candidate);
                if (! preg_match('/@(?:[a-z0-9-]+\.)*etsy(?:mail)?\.com$/', $candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /** Etsy username of the buyer («…от: robinson (3966077088)», «примечание от пользователя robinson»). */
    protected function extractBuyerUsername(string $text, string $raw): ?string
    {
        // HTML template links the buyer's profile: https://www.etsy.com/people/<username>
        if (preg_match('~etsy\.com/people/([A-Za-z0-9_\-.]{2,64})~i', $raw, $m)) {
            return $m[1];
        }

        foreach ([
            '/(?:от\s+пользователя|from\s+(?:the\s+)?(?:buyer|user))\s+([A-Za-z0-9_\-.]{2,64})/iu',
            '/(?:Покупатель|Buyer)\s*:\s*([A-Za-z0-9_\-.]{2,64})/iu',
        ] as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return rtrim($m[1], '.:');
            }
        }

        return null;
    }

    public function looksLikeSaleEmail(string $subject, string $text, string $raw = ''): bool
    {
        // Service notices about an order, not a sale: «Обработка заказа Etsy от …»,
        // «Не удалось завершить сделку по продаже клиенту …» (no order number, no total).
        if (preg_match('/^\s*(?:Обработка\s+заказа|Не\s+удалось\s+завершить\s+сделку|Processing\s+(?:your\s+)?order|(?:We\s+)?couldn.?t\s+complete)/iu', $subject)) {
            return false;
        }

        $hay = mb_strtolower($subject."\n".$text."\n".$raw);

        $positive = [
            // Russian seller confirmation
            'подтверждение заказа etsy',
            'ваш заказ etsy',
            'номер вашего заказа',
            'обработку etsy продажи',
            'обработку продажи',
            'общая сумма заказа',
            'seller_order_confirmation',
            // English
            'you made a sale',
            'congratulations',
            'new order',
            'order from',
            'sold an item',
            'etsy order',
            'receipt #',
            'order #',
            'a buyer purchased',
            'just sold',
        ];

        foreach ($positive as $needle) {
            if (str_contains($hay, $needle)) {
                return true;
            }
        }

        if (preg_match('/\bsale\b/i', $subject) && preg_match('/etsy/i', $hay)) {
            return true;
        }

        return false;
    }

    protected function toPlainText(string $raw): string
    {
        if (! str_contains(strtolower($raw), '<html') && ! preg_match('/<[a-z][\s\S]*>/i', $raw)) {
            $text = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } else {
            $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $raw) ?? $raw;
            $text = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>', '</li>'], "\n", $html));
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    protected function extractOrderId(string $subject, string $text, string $raw): ?string
    {
        $patterns = [
            '/номер\s+вашего\s+заказа\s*[:：]?\s*(\d{6,})/iu',
            '/order\s*(?:id|#|number)?\s*[:#]?\s*(\d{6,})/i',
            '/receipt\s*(?:id|#|number)?\s*[:#]?\s*(\d{6,})/i',
            '/etsy\.com\/[^"\s]*orders\/(\d{6,})/i',
            '/etsy\.com\/[^"\s]*receipt[^\d]*(\d{6,})/i',
            '/\/your\/orders\/(\d{6,})/i',
            // Subject: … (3966077088)
            '/\((\d{8,})\)\s*$/u',
        ];

        foreach ([$text, $subject, $raw] as $chunk) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $chunk, $m)) {
                    return $m[1];
                }
            }
        }

        return null;
    }

    protected function extractCurrency(string $subject, string $text, string $raw, ?float $hintTotal = null): string
    {
        // Prefer currency next to order total
        if (preg_match('/общая\s+сумма\s+заказа\s*[:：]?\s*-?\s*(USD|EUR|GBP|CAD|AUD|PLN)\s*[\d.,]+/iu', $text, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/для\s*:\s*(USD|EUR|GBP|CAD|AUD|PLN)\s*[\d.,]+/iu', $subject, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/\b(USD|EUR|GBP|CAD|AUD|PLN)\b/', $subject.' '.$text.' '.$raw, $m)) {
            return strtoupper($m[1]);
        }
        if (str_contains($text, '€') || str_contains($raw, '€') || str_contains($subject, '€')) {
            return 'EUR';
        }
        if (str_contains($text, '£') || str_contains($raw, '£') || str_contains($subject, '£')) {
            return 'GBP';
        }

        return 'USD';
    }

    protected function extractOrderTotal(string $subject, string $text, string $raw): ?float
    {
        $patterns = [
            '/общая\s+сумма\s+заказа\s*[:：]?\s*-?\s*(?:USD|EUR|GBP|CAD|AUD|PLN)?\s*([$€£]?)?\s*(-?\d{1,6}(?:[.,]\d{2})?)/iu',
            '/сумма\s+заказа\s*[:：]?\s*-?\s*(?:USD|EUR|GBP|CAD|AUD|PLN)?\s*([$€£]?)?\s*(-?\d{1,6}(?:[.,]\d{2})?)/iu',
            '/order\s*total\s*[:\-]?\s*(?:USD|EUR|GBP)?\s*([$€£]?)\s*(-?\d{1,6}(?:[.,]\d{2})?)/i',
            '/(?:grand\s*total|total\s*paid|you\s*earned)\s*[:\-]?\s*([$€£]?)\s*(-?\d{1,6}(?:[.,]\d{2})?)/i',
            // Subject: для: USD 10.08
            '/для\s*:\s*(?:USD|EUR|GBP|CAD|AUD|PLN)\s*(-?\d{1,6}(?:[.,]\d{2})?)/iu',
            '/for\s*:\s*(?:USD|EUR|GBP)\s*(-?\d{1,6}(?:[.,]\d{2})?)/i',
        ];

        foreach ([$text, $subject, $raw] as $chunk) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $chunk, $m)) {
                    $amount = $m[count($m) - 1];

                    return $this->toFloat($amount);
                }
            }
        }

        return null;
    }

    /**
     * Money block from confirmation emails:
     *   Общая стоимость товара: USD 9.00
     *   Скидка: - USD 4.05
     *   Сумма заказа / Общая сумма заказа: USD 4.95
     *   Покупатель применил эти скидки: SEPTEMBRE3
     *
     * @return array{original_total: ?float, discount_amount: ?float, order_total: ?float, discount_code: ?string}
     */
    protected function extractPricingBreakdown(string $subject, string $text, string $raw): array
    {
        $hay = $text."\n".$this->toPlainText($raw);

        $original = $this->matchMoneyLabel($hay, [
            'общая\s+стоимость\s+товара',
            'item\s*total',
            'items?\s*total',
            'merchandise\s*total',
        ]);

        $discountRaw = $this->matchMoneyLabel($hay, [
            'скидка',
            'discount',
            'coupon\s*discount',
            'shop\s*discount',
        ]);
        $discount = $discountRaw !== null ? abs($discountRaw) : null;

        $orderTotal = $this->matchMoneyLabel($hay, [
            'общая\s+сумма\s+заказа',
            'сумма\s+заказа',
            'order\s*total',
            'grand\s*total',
        ]);

        $code = null;
        $codePatterns = [
            '/покупатель\s+применил\s+эти\s+скидки\s*[:：]?\s*([A-Z0-9][A-Z0-9_-]{1,40})/iu',
            '/примененные\s+скидки\s*[:：]?\s*-?\s*([A-Z0-9][A-Z0-9_-]{1,40})/iu',
            '/applied\s+(?:these\s+)?(?:coupon|discount|promo(?:tion)?\s*code)s?\s*[:：]?\s*([A-Z0-9][A-Z0-9_-]{1,40})/i',
            '/(?:coupon|promo(?:tion)?\s*code)\s*[:：]?\s*([A-Z0-9][A-Z0-9_-]{1,40})/i',
        ];
        foreach ($codePatterns as $pattern) {
            if (preg_match($pattern, $hay, $m)) {
                $code = strtoupper(trim($m[1]));
                break;
            }
        }

        // No explicit discount line but original > paid (before tax) — still store amounts we have
        if ($discount === null && $original !== null && $orderTotal !== null && $original > $orderTotal + 0.009) {
            // Don't invent discount when tax/shipping may explain the gap; only if code present
            if ($code) {
                $discount = round($original - $orderTotal, 2);
                if ($discount < 0) {
                    $discount = null;
                }
            }
        }

        if ($discount !== null && $discount <= 0) {
            $discount = null;
        }

        // If we saw original but no discount line → treat as full-price (discount 0)
        if ($original !== null && $discount === null) {
            $discount = 0.0;
        }

        return [
            'original_total' => $original,
            'discount_amount' => $discount,
            'order_total' => $orderTotal,
            'discount_code' => $code,
        ];
    }

    /**
     * @param  list<string>  $labelPatterns  regex fragments (no delimiters)
     */
    protected function matchMoneyLabel(string $text, array $labelPatterns): ?float
    {
        foreach ($labelPatterns as $label) {
            $pattern = '/'.$label.'\s*[:：]?\s*-?\s*(?:USD|EUR|GBP|CAD|AUD|PLN)?\s*-?\s*([$€£]?)?\s*(-?\d{1,6}(?:[.,]\d{2})?)/iu';
            if (preg_match($pattern, $text, $m)) {
                return $this->toFloat($m[count($m) - 1]);
            }
        }

        return null;
    }

    protected function extractOrderDatetime(string $text, string $raw): ?Carbon
    {
        $patterns = [
            '/(?:order\s*date|purchased\s*on|sold\s*on|payment\s*date|дата\s*заказа|дата\s*продажи)\s*[:\-]?\s*([A-Za-zА-Яа-яёЁ]{3,9}\s+\d{1,2},?\s+\d{4}(?:\s+\d{1,2}:\d{2}(?::\d{2})?\s*(?:AM|PM)?)?)/iu',
            '/(?:order\s*date|purchased\s*on|sold\s*on|дата\s*заказа)\s*[:\-]?\s*(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(?::\d{2})?)/iu',
            '/(?:order\s*date|purchased\s*on|sold\s*on|дата\s*заказа)\s*[:\-]?\s*(\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4}(?:\s+\d{1,2}:\d{2}(?::\d{2})?)?)/iu',
        ];

        foreach ([$text, $raw] as $chunk) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $chunk, $m)) {
                    try {
                        return Carbon::parse($m[1]);
                    } catch (\Throwable) {
                        // try next
                    }
                }
            }
        }

        return null;
    }

    protected function extractShopName(string $subject, string $text, string $raw): ?string
    {
        if (preg_match('/магазин\s*[:：]\s*([^\n\r]{2,80})/iu', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/shop\s*[:\-]\s*([^\n\r<]{2,80})/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/your\s+([A-Za-z0-9][A-Za-z0-9 _-]{1,60})\s+shop/i', $text, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/etsy\.com\/shop\/([A-Za-z0-9_-]+)/i', $raw, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * @return list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>
     */
    protected function extractItems(string $text, string $raw): array
    {
        $items = $this->extractRussianLineItems($text);

        if ($items === []) {
            $items = $this->extractHtmlTemplateItems($text);
        }

        if ($items === []) {
            $items = [];

            if (preg_match_all(
                '/etsy\.com\/listing\/(\d+)\/([a-z0-9-]+)/i',
                $raw,
                $listingMatches,
                PREG_SET_ORDER
            )) {
                foreach ($listingMatches as $match) {
                    $listingId = $match[1];
                    $slug = str_replace('-', ' ', $match[2]);
                    $items[$listingId] = [
                        'product_name' => ucwords($slug),
                        'quantity' => 1,
                        'unit_price' => null,
                        'line_total' => null,
                        'etsy_listing_id' => $listingId,
                    ];
                }
            }

            if (preg_match_all('/quantity\s*[:\-]?\s*(\d+)/i', $text, $qtyMatches)) {
                $qty = (int) ($qtyMatches[1][0] ?? 1);
                if (count($items) === 1) {
                    $key = array_key_first($items);
                    $items[$key]['quantity'] = max(1, $qty);
                }
            }

            if ($items === [] && preg_match_all(
                '/^(.{8,160}?)\s+(?:x\s*)?(\d+)?\s*([$€£]|USD|EUR)\s*(\d{1,6}(?:[.,]\d{2}))\s*$/mi',
                $text,
                $lineMatches,
                PREG_SET_ORDER
            )) {
                foreach ($lineMatches as $m) {
                    $name = trim($m[1]);
                    if ($this->isNoiseLine($name)) {
                        continue;
                    }
                    $qty = max(1, (int) ($m[2] ?: 1));
                    $price = $this->toFloat($m[4]);
                    $items[] = [
                        'product_name' => $name,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'line_total' => round($price * $qty, 2),
                        'etsy_listing_id' => null,
                    ];
                }
            }

            if ($items === [] && str_contains($raw, '<')) {
                $items = array_merge($items, $this->extractItemsFromDom($raw));
            }

            $items = array_values($items);
        }

        return $this->attachListingIds($items, $raw);
    }

    /**
     * Attach etsy_listing_id from HTML/URL links onto line items that only have a title.
     *
     * @param  list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>  $items
     * @return list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>
     */
    protected function attachListingIds(array $items, string $raw): array
    {
        if ($items === [] || $raw === '') {
            return $items;
        }

        /** @var array<string, string> $listings id => name */
        $listings = [];

        foreach ($this->extractItemsFromDom($raw) as $domItem) {
            $id = $domItem['etsy_listing_id'] ?? null;
            if ($id) {
                $listings[(string) $id] = (string) $domItem['product_name'];
            }
        }

        if (preg_match_all('/etsy\.com\/listing\/(\d+)(?:\/([a-z0-9-]+))?/i', $raw, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $id = $match[1];
                if (isset($listings[$id])) {
                    continue;
                }
                $listings[$id] = isset($match[2]) && $match[2] !== ''
                    ? ucwords(str_replace('-', ' ', $match[2]))
                    : '';
            }
        }

        if ($listings === []) {
            return $items;
        }

        $listingIds = array_keys($listings);

        // Single item + single listing → unambiguous.
        if (count($items) === 1 && count($listingIds) === 1 && empty($items[0]['etsy_listing_id'])) {
            $items[0]['etsy_listing_id'] = $listingIds[0];

            return $items;
        }

        foreach ($items as $i => $item) {
            if (! empty($item['etsy_listing_id'])) {
                continue;
            }
            $bestId = null;
            $bestScore = 0.0;
            foreach ($listings as $id => $name) {
                $score = $this->nameSimilarity((string) $item['product_name'], (string) $name);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestId = (string) $id;
                }
            }
            if ($bestId !== null && $bestScore >= 0.45) {
                $items[$i]['etsy_listing_id'] = $bestId;
                unset($listings[$bestId]);
            }
        }

        // Positional fallback when counts still match and some ids remain unused.
        $unassigned = [];
        foreach ($items as $i => $item) {
            if (empty($item['etsy_listing_id'])) {
                $unassigned[] = $i;
            }
        }
        $remainingIds = array_keys($listings);
        if (count($unassigned) > 0 && count($unassigned) === count($remainingIds)) {
            foreach ($unassigned as $offset => $itemIndex) {
                $items[$itemIndex]['etsy_listing_id'] = $remainingIds[$offset];
            }
        }

        return $items;
    }

    protected function nameSimilarity(string $a, string $b): float
    {
        $na = $this->normalizeProductKey($a);
        $nb = $this->normalizeProductKey($b);
        if ($na === '' || $nb === '') {
            return 0.0;
        }
        if ($na === $nb) {
            return 1.0;
        }
        similar_text($na, $nb, $pct);

        return $pct / 100;
    }

    /**
     * Stable-ish key for renamed listings when Etsy listing id is unknown.
     */
    public function normalizeProductKey(string $name): string
    {
        $s = mb_strtolower(trim($name));
        $s = preg_replace('/[^a-z0-9\s]+/u', ' ', $s) ?? $s;
        $stop = [
            'pdf', 'pattern', 'patterns', 'sewing', 'tutorial', 'tutorials', 'diy', 'beginner',
            'friendly', 'download', 'instant', 'digital', 'multilingual', 'instructions',
            'en', 'fr', 'option', 'with', 'and', 'the', 'for', 'easy', 'set', 'bundle',
            'printable', 'printables', 'shop',
        ];
        $tokens = preg_split('/\s+/', $s) ?: [];
        $tokens = array_values(array_filter(
            $tokens,
            fn ($t) => $t !== '' && mb_strlen($t) > 2 && ! in_array($t, $stop, true)
        ));

        return implode(' ', array_slice($tokens, 0, 8));
    }

    /**
     * Russian seller confirmation blocks:
     *   Идентификатор транзакции: …
     *   Изделие: …
     *   Количество: …
     *   Цена изделия: USD 6.00
     *
     * @return list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>
     */
    /**
     * HTML confirmation template (2026): the item title stands on its own line right above
     * «Магазин: …» / «Shop: …», followed by «Количество: N» and «Цена…: USD 8.00».
     *
     * @return list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>
     */
    protected function extractHtmlTemplateItems(string $text): array
    {
        $lines = array_values(array_filter(
            array_map(fn ($l) => trim(preg_replace('/\s+/u', ' ', $l) ?? $l), preg_split('/\R/u', $text) ?: []),
            fn ($l) => $l !== ''
        ));

        $items = [];
        foreach ($lines as $i => $line) {
            if ($i === 0 || ! preg_match('/^(?:Магазин|Shop)\s*:/iu', $line)) {
                continue;
            }

            $name = $lines[$i - 1];
            if ($this->isNoiseLine($name) || preg_match('/[:：]$/u', $name)) {
                continue;
            }

            $qty = 1;
            $price = null;
            for ($j = $i + 1; $j < min(count($lines), $i + 12); $j++) {
                if (preg_match('/^(?:Магазин|Shop)\s*:/iu', $lines[$j])) {
                    break;
                }
                if (preg_match('/^(?:Количество|Quantity)\s*:\s*(\d+)/iu', $lines[$j], $m)) {
                    $qty = max(1, (int) $m[1]);
                } elseif ($price === null && preg_match('/^(?:Цена|Price|Item price)\b[^:]*:\s*(.*)$/iu', $lines[$j], $m)) {
                    $amount = $m[1] !== '' ? $m[1] : ($lines[$j + 1] ?? '');
                    if (preg_match('/(\d{1,6}(?:[.,]\d{2})?)/', $amount, $pm)) {
                        $price = $this->toFloat($pm[1]);
                    }
                }
            }

            $items[] = [
                'product_name' => mb_substr($name, 0, 255),
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $price !== null ? round($price * $qty, 2) : null,
                'etsy_listing_id' => null,
            ];
        }

        return $items;
    }

    protected function extractRussianLineItems(string $text): array
    {
        $items = [];

        if (! preg_match_all(
            '/изделие\s*[:：]\s*(.+?)\s*\n\s*количество\s*[:：]\s*(\d+)\s*\n\s*цена\s+изделия\s*[:：]\s*(?:USD|EUR|GBP|CAD|AUD|PLN)?\s*([$€£]?)?\s*(-?\d{1,6}(?:[.,]\d{2})?)/iu',
            $text,
            $matches,
            PREG_SET_ORDER
        )) {
            // Fallback: изделие + цена without requiring exact line breaks
            if (! preg_match_all(
                '/изделие\s*[:：]\s*(.+?)(?:\s+количество\s*[:：]\s*(\d+))?(?:\s+цена\s+изделия\s*[:：]\s*(?:USD|EUR|GBP)?\s*([$€£]?)?\s*(-?\d{1,6}(?:[.,]\d{2})?))?/iu',
                $text,
                $matches,
                PREG_SET_ORDER
            )) {
                return [];
            }
        }

        foreach ($matches as $m) {
            $name = trim(preg_replace('/\s+/', ' ', $m[1]) ?? '');
            // Stop at next known label if greedy match spilled
            $name = preg_replace('/\s+(Идентификатор|Количество|Цена|Общая|Подытог|Скидка|Доставка|Налог).*$/iu', '', $name) ?? $name;
            $name = trim($name);
            if ($name === '' || $this->isNoiseLine($name)) {
                continue;
            }
            $qty = max(1, (int) ($m[2] ?: 1));
            $price = isset($m[4]) && $m[4] !== '' ? $this->toFloat($m[4]) : null;
            $items[] = [
                'product_name' => mb_substr($name, 0, 255),
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $price !== null ? round($price * $qty, 2) : null,
                'etsy_listing_id' => null,
            ];
        }

        return $items;
    }

    /**
     * @return list<array{product_name: string, quantity: int, unit_price: ?float, line_total: ?float, etsy_listing_id: ?string}>
     */
    protected function extractItemsFromDom(string $html): array
    {
        $items = [];
        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        if (! @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html)) {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            return [];
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//a[contains(@href,"etsy.com/listing/")]') as $a) {
            /** @var \DOMElement $a */
            $href = $a->getAttribute('href');
            $listingId = null;
            if (preg_match('/listing\/(\d+)/', $href, $m)) {
                $listingId = $m[1];
            }
            $name = trim(preg_replace('/\s+/', ' ', $a->textContent ?? '') ?? '');
            if ($name === '' || strlen($name) < 3) {
                continue;
            }
            if ($listingId && isset($items[$listingId])) {
                continue;
            }
            $key = $listingId ?: md5($name);
            $items[$key] = [
                'product_name' => $name,
                'quantity' => 1,
                'unit_price' => null,
                'line_total' => null,
                'etsy_listing_id' => $listingId,
            ];
        }

        return array_values($items);
    }

    protected function guessSingleProductName(string $text): ?string
    {
        $lines = preg_split('/\R+/', $text) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (strlen($line) < 8 || strlen($line) > 140) {
                continue;
            }
            if ($this->isNoiseLine($line)) {
                continue;
            }
            if (preg_match('/\d/', $line) && preg_match('/([$€£]|USD|EUR|total|order|сумма|цена)/iu', $line)) {
                continue;
            }

            return $line;
        }

        return null;
    }

    protected function isNoiseLine(string $name): bool
    {
        $lower = mb_strtolower($name);
        $noise = [
            'order total', 'subtotal', 'shipping', 'tax', 'discount', 'etsy',
            'quantity', 'price', 'item', 'congratulations', 'you made a sale',
            'view order', 'shop manager', 'help center', 'unsubscribe',
            'общая сумма', 'подытог', 'доставка', 'налог', 'скидка',
            'количество', 'цена изделия', 'идентификатор', 'магазин',
            'подтверждение', 'ваш заказ', 'примечание', 'покупатель',
            'сведения о заказе', 'информация по заказу', 'общая стоимость',
        ];
        foreach ($noise as $n) {
            if (str_contains($lower, $n)) {
                return true;
            }
        }

        return false;
    }

    protected function toFloat(string $value): float
    {
        $normalized = str_replace([' ', ','], ['', '.'], $value);
        if (substr_count($normalized, '.') > 1) {
            $normalized = str_replace('.', '', substr($normalized, 0, strrpos($normalized, '.'))).substr($normalized, strrpos($normalized, '.'));
        }

        return round((float) $normalized, 2);
    }
}
