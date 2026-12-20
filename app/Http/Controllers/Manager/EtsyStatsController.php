<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\EtsyMailImport;
use App\Models\EtsyOrder;
use App\Models\EtsyOrderItem;
use App\Models\EtsyPayout;
use App\Models\Shop;
use App\Services\EtsySales\EtsyMailbox;
use App\Services\EtsySales\EtsySaleEmailParser;
use App\Services\EtsySales\EtsySalesImporter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Etsy sales statistics (ported from smm-admin /smm/stats) and the mailbox import.
 */
class EtsyStatsController extends Controller
{
    public function summary(Request $request, EtsySaleEmailParser $parser): JsonResponse
    {
        [$from, $to, $shopId, $tz] = $this->filters($request);

        $orders = $this->ordersQuery($from, $to, $shopId)->get([
            'id', 'shop_id', 'order_datetime', 'email_datetime', 'order_total', 'original_total',
            'discount_amount', 'discount_code', 'tax_amount', 'currency', 'buyer_email', 'buyer_username',
        ]);
        $orderIds = $orders->pluck('id');
        $unitsByOrder = $orderIds->isEmpty() ? collect() : EtsyOrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->groupBy('order_id')
            ->pluck(DB::raw('SUM(quantity)'), 'order_id');
        $fees = $this->feeRates();
        $feeSums = ['transaction' => 0.0, 'processing' => 0.0, 'listing' => 0.0];
        $grossTotal = 0.0;
        $taxSum = 0.0;

        $emptyDisc = [
            'discounted_orders' => 0,
            'full_price_orders' => 0,
            'discounted_orders_pct' => null,
            'avg_discount_pct' => null,
            'discount_sum' => 0.0,
            'original_sum' => 0.0,
            'discount_rate' => null,
            '_disc_pct_sum' => 0.0,
            '_disc_pct_n' => 0,
        ];

        $byHour = [];
        for ($h = 0; $h < 24; $h++) {
            $byHour[$h] = array_merge(['hour' => $h, 'orders' => 0, 'revenue' => 0.0], $emptyDisc);
        }
        $byTimeOfDay = [];
        foreach (['night', 'morning', 'afternoon', 'evening'] as $key) {
            $byTimeOfDay[$key] = array_merge(['key' => $key, 'orders' => 0, 'revenue' => 0.0], $emptyDisc);
        }
        $byWeekday = [];
        for ($d = 0; $d < 7; $d++) {
            $byWeekday[$d] = array_merge(['weekday' => $d, 'orders' => 0, 'revenue' => 0.0], $emptyDisc);
        }

        $byDay = [];
        $dayMode = ($from && $to) ? 'date' : 'day_of_month';
        if ($dayMode === 'date') {
            $cursor = $from->copy()->timezone($tz)->startOfDay();
            $endDay = $to->copy()->timezone($tz)->startOfDay();
            while ($cursor->lte($endDay)) {
                $byDay[$cursor->toDateString()] = ['date' => $cursor->toDateString(), 'day' => (int) $cursor->day, 'orders' => 0, 'revenue' => 0.0];
                $cursor->addDay();
            }
        } else {
            for ($d = 1; $d <= 31; $d++) {
                $byDay[$d] = ['date' => null, 'day' => $d, 'orders' => 0, 'revenue' => 0.0];
            }
        }

        $byMonthPhase = [
            'start' => ['key' => 'start', 'label_days' => '1–10', 'orders' => 0, 'revenue' => 0.0],
            'middle' => ['key' => 'middle', 'label_days' => '11–20', 'orders' => 0, 'revenue' => 0.0],
            'end' => ['key' => 'end', 'label_days' => '21–31', 'orders' => 0, 'revenue' => 0.0],
        ];

        $totalRevenue = 0.0;
        $currency = 'USD';
        $discountedOrders = 0;
        $ordersWithPricing = 0;
        $discountSum = 0.0;
        $originalSum = 0.0;
        $avgDiscPctSum = 0.0;
        $avgDiscPctN = 0;
        $buyers = [];

        foreach ($orders as $order) {
            $dt = $order->order_datetime ?? $order->email_datetime;
            // Revenue as Etsy shows it: price after discount, without the tax the buyer paid on top.
            $gross = (float) ($order->order_total ?? 0);
            $tax = (float) ($order->tax_amount ?? 0);
            $revenue = $gross - $tax;
            $totalRevenue += $revenue;
            $grossTotal += $gross;
            $taxSum += $tax;
            $feeSums['transaction'] += $revenue * $fees['transaction_pct'] / 100;
            $feeSums['processing'] += $gross > 0 ? $gross * $fees['processing_pct'] / 100 + $fees['processing_fixed'] : 0;
            $feeSums['listing'] += (int) ($unitsByOrder[$order->id] ?? 1) * $fees['listing'];
            if ($order->currency) {
                $currency = $order->currency;
            }

            $buyerKey = $order->buyer_email ?: ($order->buyer_username ? 'user:'.$order->buyer_username : null);
            if ($buyerKey !== null) {
                $b = $buyers[$buyerKey] ?? ['email' => $order->buyer_email, 'username' => $order->buyer_username, 'orders' => 0, 'revenue' => 0.0, 'last_order_at' => null];
                $b['orders']++;
                $b['revenue'] += $revenue;
                $b['username'] ??= $order->buyer_username;
                if ($dt && ($b['last_order_at'] === null || $dt->gt($b['last_order_at']))) {
                    $b['last_order_at'] = $dt;
                }
                $buyers[$buyerKey] = $b;
            }

            $original = $order->original_total !== null ? (float) $order->original_total : null;
            $discount = $order->discount_amount !== null ? (float) $order->discount_amount : null;
            $hasPricing = $original !== null;
            $isDiscounted = $discount !== null && $discount > 0;
            $discPct = ($hasPricing && $isDiscounted && $original > 0) ? ($discount / $original * 100) : null;

            if ($hasPricing) {
                $ordersWithPricing++;
                $originalSum += $original;
                $discountSum += max(0, (float) ($discount ?? 0));
            }
            if ($isDiscounted) {
                $discountedOrders++;
                if ($discPct !== null) {
                    $avgDiscPctSum += $discPct;
                    $avgDiscPctN++;
                }
            }

            if (! $dt) {
                continue;
            }

            $local = $dt->copy()->timezone($tz);
            $hour = (int) $local->format('G');
            $weekday = (int) $local->dayOfWeek; // 0 = Sunday
            $dayOfMonth = (int) $local->day;
            $tod = match (true) {
                $hour <= 5 => 'night',
                $hour <= 11 => 'morning',
                $hour <= 17 => 'afternoon',
                default => 'evening',
            };

            $dayKey = $dayMode === 'date' ? $local->toDateString() : $dayOfMonth;
            if (isset($byDay[$dayKey])) {
                $byDay[$dayKey]['orders']++;
                $byDay[$dayKey]['revenue'] = round($byDay[$dayKey]['revenue'] + $revenue, 2);
            }

            $phaseKey = $dayOfMonth <= 10 ? 'start' : ($dayOfMonth <= 20 ? 'middle' : 'end');
            $byMonthPhase[$phaseKey]['orders']++;
            $byMonthPhase[$phaseKey]['revenue'] = round($byMonthPhase[$phaseKey]['revenue'] + $revenue, 2);

            $buckets = [&$byHour[$hour], &$byTimeOfDay[$tod], &$byWeekday[$weekday]];
            foreach ($buckets as &$bucket) {
                $bucket['orders']++;
                $bucket['revenue'] = round($bucket['revenue'] + $revenue, 2);
                if ($hasPricing) {
                    $bucket['original_sum'] = round($bucket['original_sum'] + $original, 2);
                    $bucket['discount_sum'] = round($bucket['discount_sum'] + max(0, (float) ($discount ?? 0)), 2);
                    if ($isDiscounted) {
                        $bucket['discounted_orders']++;
                        if ($discPct !== null) {
                            $bucket['_disc_pct_sum'] += $discPct;
                            $bucket['_disc_pct_n']++;
                        }
                    } else {
                        $bucket['full_price_orders']++;
                    }
                }
            }
            unset($bucket);
        }

        $finalizeDisc = function (array $row): array {
            $discounted = (int) ($row['discounted_orders'] ?? 0);
            $priced = $discounted + (int) ($row['full_price_orders'] ?? 0);
            $row['discounted_orders_pct'] = $priced > 0 ? round($discounted / $priced * 100, 1) : null;
            $n = (int) ($row['_disc_pct_n'] ?? 0);
            $row['avg_discount_pct'] = $n > 0 ? round($row['_disc_pct_sum'] / $n, 1) : null;
            $orig = (float) ($row['original_sum'] ?? 0);
            $row['discount_rate'] = $orig > 0 ? round((float) ($row['discount_sum'] ?? 0) / $orig * 100, 1) : null;
            unset($row['_disc_pct_sum'], $row['_disc_pct_n']);

            return $row;
        };

        $repeatBuyers = collect($buyers)->filter(fn ($b) => $b['orders'] > 1);
        $feeSums['vat'] = ($feeSums['transaction'] + $feeSums['processing'] + $feeSums['listing']) * $fees['vat_on_fees_pct'] / 100;
        $feeSums = array_map(fn ($v) => round($v, 2), $feeSums);
        $feesTotal = round(array_sum($feeSums), 2);

        return response()->json([
            'summary' => [
                'orders' => $orders->count(),
                'revenue' => round($totalRevenue, 2),
                'gross_total' => round($grossTotal, 2),
                'tax_sum' => round($taxSum, 2),
                'fees' => [...$feeSums, 'total' => $feesTotal],
                'fee_rates' => $fees,
                'profit' => round($totalRevenue - $feesTotal, 2),
                'currency' => $currency,
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                'timezone' => $tz,
                'shop_id' => $shopId,
                'orders_with_pricing' => $ordersWithPricing,
                'discounted_orders' => $discountedOrders,
                'full_price_orders' => max(0, $ordersWithPricing - $discountedOrders),
                'discounted_orders_pct' => $ordersWithPricing > 0 ? round($discountedOrders / $ordersWithPricing * 100, 1) : null,
                'avg_discount_pct' => $avgDiscPctN > 0 ? round($avgDiscPctSum / $avgDiscPctN, 1) : null,
                'discount_sum' => round($discountSum, 2),
                'original_sum' => round($originalSum, 2),
                'discount_rate' => $originalSum > 0 ? round($discountSum / $originalSum * 100, 1) : null,
                'buyers' => count($buyers),
                'repeat_buyers' => $repeatBuyers->count(),
                'repeat_orders' => $repeatBuyers->sum('orders'),
            ],
            'by_hour' => array_map($finalizeDisc, array_values($byHour)),
            'by_day' => array_values($byDay),
            'by_day_mode' => $dayMode,
            'by_month_phase' => array_values($byMonthPhase),
            'by_time_of_day' => array_map($finalizeDisc, array_values($byTimeOfDay)),
            'by_weekday' => array_map($finalizeDisc, array_values($byWeekday)),
            'top_products' => $this->topProducts($orderIds->all(), $parser),
            'by_promo_code' => $this->byPromoCode($orderIds->all()),
            'top_buyers' => collect($buyers)
                ->sortBy([['orders', 'desc'], ['revenue', 'desc']])
                ->take(25)
                ->map(fn ($b) => [...$b, 'revenue' => round($b['revenue'], 2), 'last_order_at' => $b['last_order_at']?->toIso8601String()])
                ->values(),
            'recent_orders' => $this->recentOrders($from, $to, $shopId),
            'payouts' => $this->payouts($shopId, $tz),
            'shops' => $this->etsyShops(),
            'mail' => $this->mailPayload(),
        ]);
    }

    /** One import step for a mailbox: reads as many new e-mails as fit in ~25 s. The page repeats it until done. */
    public function import(Request $request, EtsySalesImporter $importer): JsonResponse
    {
        $account = (string) $request->input('account');
        if (! in_array($account, EtsyMailbox::accountKeys(), true)) {
            return response()->json(['message' => 'Неизвестный почтовый ящик.'], 422);
        }

        @set_time_limit(90);

        try {
            $result = $importer->run($account, 25);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            ...$result,
            'orders_in_db' => EtsyOrder::query()->count(),
            'mail' => $this->mailPayload(),
        ]);
    }

    /** Reads the whole mailbox again on the next import (orders already saved are skipped). */
    public function rewind(Request $request, EtsySalesImporter $importer): JsonResponse
    {
        $account = (string) $request->input('account');
        if (! in_array($account, EtsyMailbox::accountKeys(), true)) {
            return response()->json(['message' => 'Неизвестный почтовый ящик.'], 422);
        }

        $importer->rewind($account);

        return response()->json(['mail' => $this->mailPayload()]);
    }

    /**
     * @param  list<int>  $orderIds
     * @return list<array<string, mixed>>
     */
    private function topProducts(array $orderIds, EtsySaleEmailParser $parser): array
    {
        if ($orderIds === []) {
            return [];
        }

        $buckets = [];
        $items = EtsyOrderItem::query()
            ->whereIn('order_id', $orderIds)
            ->orderByDesc('id')
            ->get(['id', 'order_id', 'product_id', 'product_name', 'etsy_listing_id', 'quantity', 'line_total']);

        // Line prices are before the order discount; scale them to what was actually paid (without tax).
        $paidShare = EtsyOrder::query()->whereIn('id', $orderIds)->get(['id', 'order_total', 'original_total', 'tax_amount'])
            ->mapWithKeys(fn ($o) => [$o->id => (float) $o->original_total > 0
                ? max(0.0, ((float) $o->order_total - (float) $o->tax_amount) / (float) $o->original_total)
                : 1.0]);

        foreach ($items as $item) {
            $listingId = trim((string) $item->etsy_listing_id);
            if ($item->product_id) {
                $key = 'p:'.$item->product_id;
            } elseif ($listingId !== '') {
                $key = 'l:'.$listingId;
            } else {
                $norm = $parser->normalizeProductKey((string) $item->product_name);
                $key = $norm !== '' ? 'n:'.$norm : 'x:'.mb_strtolower(trim((string) $item->product_name));
            }

            $row = $buckets[$key] ?? [
                'product_id' => $item->product_id,
                'product_name' => (string) $item->product_name,
                'etsy_listing_id' => $listingId !== '' ? $listingId : null,
                'units' => 0,
                'lines' => 0,
                'revenue' => 0.0,
                'name_variants' => [],
            ];
            $row['units'] += (int) $item->quantity;
            $row['lines']++;
            $row['revenue'] += (float) ($item->line_total ?? 0) * ($paidShare[$item->order_id] ?? 1.0);
            $name = (string) $item->product_name;
            if ($name !== '' && ! in_array($name, $row['name_variants'], true)) {
                $row['name_variants'][] = $name;
            }
            $buckets[$key] = $row;
        }

        $productIds = collect($buckets)->pluck('product_id')->filter()->unique()->values();
        $products = DB::table('products')->whereIn('id', $productIds)->get(['id', 'name', 'code', 'is_published'])->keyBy('id');

        return collect($buckets)
            ->map(function (array $row) use ($products) {
                $product = $row['product_id'] ? $products->get($row['product_id']) : null;

                return [
                    'product_id' => $product?->id,
                    'product_name' => $product?->name ?? $row['product_name'],
                    'site_url' => $product && $product->is_published ? route('shop.show', $product->code) : null,
                    'etsy_listing_id' => $row['etsy_listing_id'],
                    'name_variants' => count($row['name_variants']) > 1 ? $row['name_variants'] : [],
                    'units' => $row['units'],
                    'lines' => $row['lines'],
                    'revenue' => round($row['revenue'], 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(25)
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $orderIds
     * @return list<array<string, mixed>>
     */
    private function byPromoCode(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        // Order-level pricing per promo (joining items would double-count money).
        $pricing = [];
        foreach (EtsyOrder::query()->whereIn('id', $orderIds)->get(['discount_code', 'original_total', 'discount_amount']) as $order) {
            $code = trim((string) $order->discount_code);
            $pricing[$code] ??= ['original_sum' => 0.0, 'discount_sum' => 0.0, 'pct_sum' => 0.0, 'pct_n' => 0];
            $original = $order->original_total !== null ? (float) $order->original_total : null;
            $discount = $order->discount_amount !== null ? (float) $order->discount_amount : null;
            if ($original === null || $original <= 0) {
                continue;
            }
            $pricing[$code]['original_sum'] += $original;
            $pricing[$code]['discount_sum'] += max(0, (float) ($discount ?? 0));
            if ($discount !== null && $discount > 0) {
                $pricing[$code]['pct_sum'] += $discount / $original * 100;
                $pricing[$code]['pct_n']++;
            }
        }

        $merged = [];
        $rows = DB::table('etsy_order_items')
            ->join('etsy_orders', 'etsy_orders.id', '=', 'etsy_order_items.order_id')
            ->whereIn('etsy_order_items.order_id', $orderIds)
            ->groupBy('etsy_orders.discount_code')
            ->get(['etsy_orders.discount_code', DB::raw('SUM(etsy_order_items.quantity) as units'), DB::raw('COUNT(DISTINCT etsy_orders.id) as orders')]);

        foreach ($rows as $row) {
            $code = trim((string) $row->discount_code);
            $merged[$code] ??= ['units' => 0, 'orders' => 0];
            $merged[$code]['units'] += (int) $row->units;
            $merged[$code]['orders'] += (int) $row->orders;
        }

        return collect($merged)
            ->map(function (array $row, string $code) use ($pricing) {
                $p = $pricing[$code] ?? null;
                $originalSum = (float) ($p['original_sum'] ?? 0);
                $discountSum = (float) ($p['discount_sum'] ?? 0);
                $pctN = (int) ($p['pct_n'] ?? 0);

                return [
                    'promo_code' => $code,
                    'units' => $row['units'],
                    'orders' => $row['orders'],
                    'avg_discount_pct' => $pctN > 0 ? round($p['pct_sum'] / $pctN, 1) : ($originalSum > 0 && $discountSum <= 0 ? 0.0 : null),
                    'discount_rate' => $originalSum > 0 ? round($discountSum / $originalSum * 100, 1) : null,
                ];
            })
            ->sortByDesc('units')
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function recentOrders(?Carbon $from, ?Carbon $to, ?int $shopId): array
    {
        return $this->ordersQuery($from, $to, $shopId)
            ->with(['items:id,order_id,product_id,product_name,quantity,line_total', 'shop:id,name,color'])
            ->orderByDesc(DB::raw('COALESCE(order_datetime, email_datetime)'))
            ->limit(100)
            ->get()
            ->map(fn (EtsyOrder $o) => [
                'id' => $o->id,
                'etsy_order_id' => $o->etsy_order_id,
                'ordered_at' => ($o->order_datetime ?? $o->email_datetime)?->toIso8601String(),
                'shop' => $o->shop ? ['id' => $o->shop->id, 'name' => $o->shop->name, 'color' => $o->shop->color] : null,
                'order_total' => $o->order_total !== null ? (float) $o->order_total : null,
                'tax_amount' => $o->tax_amount !== null ? (float) $o->tax_amount : null,
                'original_total' => $o->original_total !== null ? (float) $o->original_total : null,
                'discount_amount' => $o->discount_amount !== null ? (float) $o->discount_amount : null,
                'discount_code' => $o->discount_code,
                'currency' => $o->currency,
                'buyer_email' => $o->buyer_email,
                'buyer_username' => $o->buyer_username,
                'items' => $o->items->map(fn ($i) => [
                    'product_id' => $i->product_id,
                    'product_name' => $i->product_name,
                    'quantity' => $i->quantity,
                ])->values(),
            ])
            ->all();
    }

    /**
     * Payouts by week (Monday–Sunday) over the last 52 weeks, split by shop. Not tied to the period filter:
     * payouts are the real money received, the clean figure without any fee estimates.
     *
     * @return array<string, mixed>
     */
    private function payouts(?int $shopId, string $tz): array
    {
        $weeks = 52;
        $thisWeek = now($tz)->startOfWeek(Carbon::MONDAY)->startOfDay();
        $start = $thisWeek->copy()->subWeeks($weeks - 1);

        $rows = EtsyPayout::query()
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->orderBy('payout_date')
            ->get(['shop_id', 'payout_date', 'amount', 'currency']);

        $series = [];
        for ($i = 0; $i < $weeks; $i++) {
            $w = $start->copy()->addWeeks($i);
            $series[$w->toDateString()] = ['week' => $w->toDateString(), 'week_end' => $w->copy()->addDays(6)->toDateString(), 'total' => 0.0, 'count' => 0, 'by_shop' => []];
        }

        foreach ($rows as $p) {
            $key = Carbon::parse($p->payout_date->toDateString(), $tz)->startOfWeek(Carbon::MONDAY)->toDateString();
            if (! isset($series[$key])) {
                continue;
            }
            $amount = (float) $p->amount;
            $series[$key]['total'] += $amount;
            $series[$key]['count']++;
            $sid = (string) ($p->shop_id ?? 0);
            $series[$key]['by_shop'][$sid] = ($series[$key]['by_shop'][$sid] ?? 0) + $amount;
        }
        $series = array_values(array_map(function ($w) {
            $w['total'] = round($w['total'], 2);
            $w['by_shop'] = array_map(fn ($v) => round($v, 2), $w['by_shop']);

            return $w;
        }, $series));

        $yearTotal = array_sum(array_column($series, 'total'));
        $last4 = array_sum(array_column(array_slice($series, -4), 'total'));
        $last = $rows->last();
        $firstInRange = $rows->first(fn ($p) => $p->payout_date->toDateString() >= $start->toDateString());
        // Average only over weeks since the first payout in range, so a shop that started mid-year is not diluted.
        $activeWeeks = $firstInRange
            ? max(1, (int) floor(Carbon::parse($firstInRange->payout_date->toDateString(), $tz)->startOfWeek(Carbon::MONDAY)->diffInWeeks($thisWeek)) + 1)
            : 0;

        return [
            'weeks' => $series,
            'currency' => $rows->first()?->currency ?? 'USD',
            'year_total' => round($yearTotal, 2),
            'last_4_weeks' => round($last4, 2),
            'avg_week' => $activeWeeks ? round($yearTotal / $activeWeeks, 2) : null,
            'active_weeks' => $activeWeeks,
            'all_time_total' => round((float) $rows->sum('amount'), 2),
            'all_time_count' => $rows->count(),
            'first_date' => $rows->first()?->payout_date->toDateString(),
            // Both shops are paid on the same day: the latest payout is the sum for that date.
            'last' => $last ? [
                'date' => $last->payout_date->toDateString(),
                'amount' => round((float) $rows->filter(fn ($p) => $p->payout_date->equalTo($last->payout_date))->sum('amount'), 2),
            ] : null,
        ];
    }

    /**
     * Etsy fee rates used for the profit estimate (config/services.php → etsy.fees).
     *
     * @return array{transaction_pct: float, processing_pct: float, processing_fixed: float, listing: float, vat_on_fees_pct: float}
     */
    private function feeRates(): array
    {
        $cfg = (array) config('services.etsy.fees', []);

        return [
            'transaction_pct' => (float) ($cfg['transaction_pct'] ?? 6.5),
            'processing_pct' => (float) ($cfg['processing_pct'] ?? 4.0),
            'processing_fixed' => (float) ($cfg['processing_fixed'] ?? 0.53),
            'listing' => (float) ($cfg['listing'] ?? 0.20),
            'vat_on_fees_pct' => (float) ($cfg['vat_on_fees_pct'] ?? 20.0),
        ];
    }

    /** @return list<array{id: int, name: string, code: string, color: ?string, account: string}> */
    private function etsyShops(): array
    {
        $out = [];
        foreach (EtsyMailbox::accountKeys() as $account) {
            $code = (string) (EtsyMailbox::accountConfig($account)['shop_code'] ?? '');
            $shop = $code !== '' ? Shop::query()->where('code', $code)->first(['id', 'name', 'code', 'color']) : null;
            if ($shop) {
                $out[] = ['id' => $shop->id, 'name' => $shop->name, 'code' => $shop->code, 'color' => $shop->color, 'account' => $account];
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function mailPayload(): array
    {
        $states = EtsyMailImport::query()->get()->keyBy('account');
        $shops = collect($this->etsyShops())->keyBy('account');

        $accounts = [];
        foreach (EtsyMailbox::accountKeys() as $account) {
            $cfg = EtsyMailbox::accountConfig($account);
            $state = $states->get($account);
            $accounts[] = [
                'key' => $account,
                'label' => $shops->get($account)['name'] ?? $account,
                'shop_id' => $shops->get($account)['id'] ?? null,
                'configured' => EtsyMailbox::isConfigured($account),
                'username' => EtsyMailbox::isConfigured($account) ? $this->maskEmail((string) $cfg['username']) : null,
                'mailbox_total' => (int) ($state->mailbox_total ?? 0),
                'processed_total' => (int) ($state->processed_total ?? 0),
                'remaining' => (int) ($state->remaining ?? 0),
                'started' => (int) ($state->last_uid ?? 0) > 0,
                'last_run_at' => $state?->last_run_at?->toIso8601String(),
                'recent_errors' => $state->recent_errors ?? [],
                'orders' => EtsyOrder::query()->where('mail_account', $account)->count(),
            ];
        }

        return [
            'imap_extension' => function_exists('imap_open'),
            'orders_in_db' => EtsyOrder::query()->count(),
            'accounts' => $accounts,
        ];
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return mb_substr($email, 0, 2).'***';
        }
        [$user, $domain] = explode('@', $email, 2);

        return mb_substr($user, 0, 2).'***@'.$domain;
    }

    /** @return array{0: ?Carbon, 1: ?Carbon, 2: ?int, 3: string} */
    private function filters(Request $request): array
    {
        $tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');
        $shopId = $request->filled('shop_id') ? (int) $request->input('shop_id') : null;

        $from = null;
        $to = null;
        if ($request->boolean('today')) {
            // "Today" is the current day in the stats timezone, decided here rather than by the browser clock.
            $from = now($tz)->startOfDay();
            $to = now($tz)->endOfDay();
        } elseif ($request->boolean('yesterday')) {
            $from = now($tz)->subDay()->startOfDay();
            $to = now($tz)->subDay()->endOfDay();
        } elseif (! $request->boolean('all_time')) {
            $from = $request->filled('from')
                ? Carbon::parse((string) $request->input('from'), $tz)->startOfDay()
                : now($tz)->subDays(90)->startOfDay();
            $to = $request->filled('to')
                ? Carbon::parse((string) $request->input('to'), $tz)->endOfDay()
                : now($tz)->endOfDay();
        }

        return [$from, $to, $shopId, $tz];
    }

    private function ordersQuery(?Carbon $from, ?Carbon $to, ?int $shopId): Builder
    {
        // Datetimes are stored in the app timezone; the period is picked in the stats timezone.
        $appTz = (string) config('app.timezone', 'UTC');
        $from = $from?->copy()->setTimezone($appTz);
        $to = $to?->copy()->setTimezone($appTz);

        return EtsyOrder::query()
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when($from, fn ($q) => $q->where(fn ($inner) => $inner->where('order_datetime', '>=', $from)
                ->orWhere(fn ($o) => $o->whereNull('order_datetime')->where('email_datetime', '>=', $from))))
            ->when($to, fn ($q) => $q->where(fn ($inner) => $inner->where('order_datetime', '<=', $to)
                ->orWhere(fn ($o) => $o->whereNull('order_datetime')->where('email_datetime', '<=', $to))));
    }
}
