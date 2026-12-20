<?php

namespace App\Services\Analytics;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Imports CSV files downloaded from Etsy Shop Manager:
 *  - monthly statement (Finances → Monthly statements): every fee, ad charge, refund and deposit;
 *  - sold orders (Settings → Options → Download Data → Orders): buyer country of each order.
 * The shop is recognised by the order numbers, which are already known from the order e-mails.
 */
class EtsyCsvImporter
{
    private const MONTHS = [
        'января' => 1, 'февраля' => 2, 'марта' => 3, 'апреля' => 4, 'мая' => 5, 'июня' => 6,
        'июля' => 7, 'августа' => 8, 'сентября' => 9, 'октября' => 10, 'ноября' => 11, 'декабря' => 12,
        'январь' => 1, 'февраль' => 2, 'март' => 3, 'апрель' => 4, 'май' => 5, 'июнь' => 6,
        'июль' => 7, 'август' => 8, 'сентябрь' => 9, 'октябрь' => 10, 'ноябрь' => 11, 'декабрь' => 12,
    ];

    /** @return array{kind: string, shop: ?string, summary: string} */
    public function import(string $path, string $name): array
    {
        [$head, $rows] = $this->read($path);
        $lower = array_map(fn ($h) => mb_strtolower(trim($h)), $head);

        if (in_array('order id', $lower, true) && in_array('ship country', $lower, true)) {
            return $this->soldOrders($head, $rows);
        }
        if (count($head) >= 8 && in_array($lower[0], ['дата', 'date'], true) && in_array($lower[1], ['тип', 'type'], true)) {
            return $this->statement($rows);
        }

        throw new RuntimeException("«{$name}»: не похоже ни на выписку за месяц, ни на файл заказов Etsy.");
    }

    // ---------------------------------------------------------------- statement

    /** @param list<list<string>> $rows */
    private function statement(array $rows): array
    {
        $lines = [];
        foreach ($rows as $r) {
            if (count($r) < 8) {
                continue;
            }
            [$date, $type, $title, $info, $currency, $amount, $fees, $net] = array_map('trim', array_slice($r, 0, 8));
            $day = $this->date($date);
            if (! $day) {
                continue;
            }
            $orderId = preg_match('/(\d{9,})/', $title.' '.$info, $m) ? $m[1] : null;
            $lines[] = [
                'month' => $day->format('Y-m'),
                'line_date' => $day->toDateString(),
                'type' => mb_substr($type, 0, 32),
                'category' => $this->category($type, $title),
                'title' => mb_substr($title, 0, 255),
                'info' => $info !== '' ? mb_substr($info, 0, 255) : null,
                'etsy_order_id' => $orderId,
                'currency' => $currency !== '' ? mb_substr($currency, 0, 3) : 'USD',
                'amount' => $this->money($amount),
                'fees' => $this->money($fees),
                'net' => $this->money($net),
            ];
        }
        if (! $lines) {
            throw new RuntimeException('В выписке нет строк с датами.');
        }

        $shopId = $this->shopByOrders(array_filter(array_column($lines, 'etsy_order_id')));
        $months = array_values(array_unique(array_column($lines, 'month')));

        DB::transaction(function () use ($lines, $shopId, $months) {
            // A statement is the whole month: a newer download replaces the older one.
            DB::table('etsy_statement_lines')->where('shop_id', $shopId)->whereIn('month', $months)->delete();
            $now = now();
            foreach (array_chunk($lines, 500) as $chunk) {
                DB::table('etsy_statement_lines')->insert(array_map(fn ($l) => [...$l, 'shop_id' => $shopId, 'created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });

        $dates = array_column($lines, 'line_date');
        sort($dates);

        return [
            'kind' => 'statement',
            'shop' => DB::table('shops')->where('id', $shopId)->value('name'),
            'summary' => sprintf('Выписка за %s: %d строк, %s – %s.', implode(', ', $months), count($lines), Carbon::parse($dates[0])->format('d.m.Y'), Carbon::parse(end($dates))->format('d.m.Y')),
        ];
    }

    private function category(string $type, string $title): string
    {
        $t = mb_strtolower($title);
        $ty = mb_strtolower($type);

        return match (true) {
            in_array($ty, ['sale', 'продажа'], true) => 'sale',
            in_array($ty, ['deposit', 'депозит'], true) => 'deposit',
            in_array($ty, ['refund', 'возврат'], true) || str_contains($t, 'refund') || str_contains($t, 'возврат') => 'refund',
            str_contains($t, 'paid by buyer') => 'buyer_tax',
            str_contains($t, 'бонус') || str_contains($t, 'credit') => 'bonus',
            str_contains($t, 'offsite') => 'offsite',
            str_contains($t, 'etsy ads') => 'ads',
            str_contains($t, 'etsy plus') || str_contains($t, 'subscription') || str_contains($t, 'подписк') => 'subscription',
            str_contains($t, 'transaction fee') => 'transaction',
            str_contains($t, 'processing fee') => 'processing',
            str_contains($t, 'listing') || str_contains($t, 'auto-renew') || str_contains($t, 'размещени') => 'listing',
            default => 'other',
        };
    }

    // ---------------------------------------------------------------- sold orders

    /**
     * @param  list<string>  $head
     * @param  list<list<string>>  $rows
     */
    private function soldOrders(array $head, array $rows): array
    {
        $idx = array_flip(array_map('trim', $head));
        $byOrder = [];
        foreach ($rows as $r) {
            $id = trim($r[$idx['Order ID']] ?? '');
            if ($id !== '') {
                $byOrder[$id] = [
                    'country' => mb_substr(trim($r[$idx['Ship Country']] ?? ''), 0, 64) ?: null,
                    'state' => isset($idx['Ship State']) ? (mb_substr(trim($r[$idx['Ship State']] ?? ''), 0, 64) ?: null) : null,
                ];
            }
        }
        if (! $byOrder) {
            throw new RuntimeException('В файле заказов нет строк.');
        }

        $shopId = $this->shopByOrders(array_keys($byOrder));
        $updated = 0;
        DB::transaction(function () use ($byOrder, &$updated) {
            foreach ($byOrder as $id => $v) {
                $updated += DB::table('etsy_orders')->where('etsy_order_id', $id)
                    ->update(['ship_country' => $v['country'], 'ship_state' => $v['state'], 'updated_at' => now()]);
            }
        });
        $unknown = count($byOrder) - $updated;
        // Покупатели show the latest country.
        app(\App\Services\Customers::class)->rebuild();

        return [
            'kind' => 'orders',
            'shop' => DB::table('shops')->where('id', $shopId)->value('name'),
            'summary' => sprintf('Заказы: %d, страна записана у %d%s.', count($byOrder), $updated, $unknown ? ", {$unknown} нет в базе (письма ещё не загружены)" : ''),
        ];
    }

    // ---------------------------------------------------------------- helpers

    /** @param list<string> $orderIds */
    private function shopByOrders(array $orderIds): int
    {
        $counts = DB::table('etsy_orders')->whereIn('etsy_order_id', array_values(array_unique($orderIds)))
            ->whereNotNull('shop_id')->groupBy('shop_id')->pluck(DB::raw('COUNT(*)'), 'shop_id')->all();
        if (! $counts) {
            throw new RuntimeException('Не удалось определить магазин: ни одного заказа из файла нет в базе. Сначала загрузите продажи из почты.');
        }
        arsort($counts);

        return (int) array_key_first($counts);
    }

    /** @return array{0: list<string>, 1: list<list<string>>} */
    private function read(string $path): array
    {
        $h = fopen($path, 'r');
        if (! $h) {
            throw new RuntimeException('Не удалось прочитать файл.');
        }
        if (fread($h, 3) !== "\xEF\xBB\xBF") {
            rewind($h);
        }
        $head = fgetcsv($h, 0, ',', '"', '') ?: [];
        $rows = [];
        while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
            if ($r !== [null]) {
                $rows[] = $r;
            }
        }
        fclose($h);

        return [$head, $rows];
    }

    private function money(string $s): float
    {
        $s = trim($s);
        if ($s === '' || $s === '--') {
            return 0.0;
        }
        $neg = str_contains($s, '-');
        $v = (float) preg_replace('/[^\d.]/', '', str_replace(',', '', $s));

        return $neg ? -$v : $v;
    }

    private function date(string $s): ?Carbon
    {
        $s = trim($s);
        try {
            if (preg_match('/^(\d{1,2})\s+(\p{L}+)\s+(\d{4})$/u', $s, $m) && isset(self::MONTHS[mb_strtolower($m[2])])) {
                return Carbon::create((int) $m[3], self::MONTHS[mb_strtolower($m[2])], (int) $m[1]);
            }

            return Carbon::parse($s)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
