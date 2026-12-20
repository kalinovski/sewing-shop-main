<?php

namespace App\Services\Analytics;

use App\Models\EtsyPayout;
use App\Models\Media;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Business analytics of the Etsy shops, built from the order e-mails (etsy_orders / etsy_order_items)
 * and payout e-mails (etsy_payouts).
 *
 * Money is "revenue": what buyers paid after discounts, without the sales tax Etsy collects itself.
 * Item revenue = line price × (order revenue / order price before discount), so items add up to the order.
 * A product's start date is its first sale: real listing dates are not known. Products that sold in the
 * first 30 days of a shop's mail history were already on sale before it, so they are "catalog before tracking"
 * and left out of launch cohorts and new-product figures.
 */
class BusinessAnalytics
{
    private const PRE_TRACKING_DAYS = 30;

    private string $tz;

    private CarbonImmutable $today;

    /** @var list<array{id: int, shop_id: ?int, day: string, ts: int, revenue: float, gross: float, units: int, discount_pct: ?float, buyer: string, products: list<int>}> */
    private array $orders = [];

    /** @var list<array{order_id: int, shop_id: ?int, product_id: ?int, day: string, ts: int, units: int, revenue: float}> */
    private array $items = [];

    /** @var array<int, object> */
    private array $products = [];

    /** @var array<int, string> product_id => first sale day */
    private array $firstSale = [];

    /** @var array<int, string> product_id => last sale day */
    private array $lastSale = [];

    /** @var array<int, bool> product_id => sold before tracking started */
    private array $preTracking = [];

    public function __construct(private ?int $shopId = null)
    {
        $this->tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');
        $this->today = CarbonImmutable::now($this->tz)->startOfDay();
        $this->load();
    }

    /** @return array<string, mixed> */
    /** @param int $days window length; 0 = all time (from the first sale, nothing to compare with) */
    public function report(int $days): array
    {
        $end = $this->today;
        if ($days === 0) {
            $start = CarbonImmutable::parse($this->trackingFrom() ?? $end->toDateString(), $this->tz);
            $days = $this->daysBetween($start->toDateString(), $end->toDateString()) + 1;
            $this->noCompare = true;
        } else {
            $start = $end->subDays($days - 1);
        }
        $prevEnd = $start->subDay();
        $prevStart = $prevEnd->subDays($days - 1);

        return [
            'timezone' => $this->tz,
            'today' => $end->toDateString(),
            'window' => ['days' => $days, 'all_time' => $this->noCompare, 'from' => $start->toDateString(), 'to' => $end->toDateString(), 'prev_from' => $this->noCompare ? null : $prevStart->toDateString(), 'prev_to' => $this->noCompare ? null : $prevEnd->toDateString()],
            'tracking_from' => $this->trackingFrom(),
            'overview' => $this->overview($start, $end, $prevStart, $prevEnd),
            'products' => $this->productTable($start, $end),
            'categories' => $this->groups('category', $start, $end),
            'collections' => $this->groups('collection', $start, $end),
            'cohorts' => $this->cohorts(),
            'age_groups' => $this->ageGroups($start, $end),
            'discounts' => $this->discounts(),
            'customers' => $this->customers(),
            'pairs' => $this->pairs(),
            'forecast' => $this->forecast(),
            'finance' => $this->finance(),
            'countries' => $this->countries($start, $end),
            'thumbs' => $this->thumbs(),
        ];
    }

    // ---------------------------------------------------------------- loading

    private function load(): void
    {
        $appTz = (string) config('app.timezone', 'UTC');

        $orders = DB::table('etsy_orders')
            ->when($this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->get(['id', 'shop_id', 'order_datetime', 'email_datetime', 'order_total', 'original_total', 'discount_amount', 'tax_amount', 'buyer_email', 'buyer_username', 'ship_country']);

        $items = DB::table('etsy_order_items')
            ->whereIn('order_id', $orders->pluck('id'))
            ->get(['order_id', 'product_id', 'quantity', 'line_total'])
            ->groupBy('order_id');

        foreach ($orders as $o) {
            $at = CarbonImmutable::parse((string) ($o->order_datetime ?? $o->email_datetime), $appTz)->setTimezone($this->tz);
            $revenue = max(0.0, (float) $o->order_total - (float) $o->tax_amount);
            $original = (float) $o->original_total;
            $share = $original > 0 ? $revenue / $original : 1.0;
            $buyer = mb_strtolower(trim((string) ($o->buyer_email ?: $o->buyer_username)));

            $lines = $items->get($o->id, collect());
            $lineSum = (float) $lines->sum('line_total');
            $units = 0;
            $productIds = [];
            foreach ($lines as $line) {
                $qty = max(1, (int) $line->quantity);
                $units += $qty;
                // Without line prices the order revenue is split by quantity.
                $itemRevenue = $lineSum > 0 ? (float) $line->line_total * $share : $revenue * $qty / max(1, $lines->sum('quantity'));
                $this->items[] = [
                    'order_id' => (int) $o->id,
                    'shop_id' => $o->shop_id !== null ? (int) $o->shop_id : null,
                    'product_id' => $line->product_id !== null ? (int) $line->product_id : null,
                    'day' => $at->toDateString(),
                    'ts' => $at->getTimestamp(),
                    'units' => $qty,
                    'revenue' => $itemRevenue,
                ];
                if ($line->product_id) {
                    $productIds[] = (int) $line->product_id;
                }
            }

            $this->orders[] = [
                'id' => (int) $o->id,
                'shop_id' => $o->shop_id !== null ? (int) $o->shop_id : null,
                'day' => $at->toDateString(),
                'ts' => $at->getTimestamp(),
                'revenue' => $revenue,
                'gross' => (float) $o->order_total,
                'units' => $units,
                'discount_pct' => $original > 0 ? round((float) $o->discount_amount / $original * 100, 1) : null,
                'buyer' => $buyer !== '' ? $buyer : 'order:'.$o->id,
                'country' => $o->ship_country,
                'products' => array_values(array_unique($productIds)),
            ];
        }

        usort($this->orders, fn ($a, $b) => $a['ts'] <=> $b['ts']);
        usort($this->items, fn ($a, $b) => $a['ts'] <=> $b['ts']);

        $shopStart = [];
        foreach ($this->orders as $o) {
            $shopStart[$o['shop_id'] ?? 0] ??= $o['day'];
        }

        foreach ($this->items as $it) {
            if (! $it['product_id']) {
                continue;
            }
            $pid = $it['product_id'];
            if (! isset($this->firstSale[$pid])) {
                $this->firstSale[$pid] = $it['day'];
                $begin = CarbonImmutable::parse($shopStart[$it['shop_id'] ?? 0], $this->tz);
                $this->preTracking[$pid] = CarbonImmutable::parse($it['day'], $this->tz)->lt($begin->addDays(self::PRE_TRACKING_DAYS));
            }
            $this->lastSale[$pid] = $it['day'];
        }

        $this->products = DB::table('products')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('collections', 'collections.id', '=', 'products.collection_id')
            ->leftJoin('shops', 'shops.id', '=', 'products.shop_id')
            ->where(fn ($q) => $q->whereIn('products.id', array_keys($this->firstSale))
                ->orWhere(fn ($a) => $a->whereNotNull('products.etsy_listing_id')->whereNull('products.deleted_at')))
            ->when($this->shopId, fn ($q) => $q->where('products.shop_id', $this->shopId))
            ->get([
                'products.id', 'products.name', 'products.shop_id', 'products.price', 'products.is_bundle', 'products.deleted_at',
                'products.etsy_listing_id', 'products.category_id', 'categories.name as category', 'products.collection_id',
                'collections.name as collection', 'shops.name as shop_name',
            ])
            ->keyBy('id')
            ->all();
    }

    private bool $noCompare = false;

    private function trackingFrom(): ?string
    {
        return $this->orders[0]['day'] ?? null;
    }

    // ---------------------------------------------------------------- helpers

    private function inRange(string $day, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return $day >= $from->toDateString() && $day <= $to->toDateString();
    }

    private function daysBetween(string $from, string $to): int
    {
        return (int) CarbonImmutable::parse($from, $this->tz)->diffInDays(CarbonImmutable::parse($to, $this->tz));
    }

    /** @param list<float> $values */
    private function median(array $values): ?float
    {
        if ($values === []) {
            return null;
        }
        sort($values);
        $n = count($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    private function money(?float $v): ?float
    {
        return $v === null ? null : round($v, 2);
    }

    private function pct(float $part, float $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }

    /** Etsy fees estimated with the same rates as the sales statistics (config services.etsy.fees). */
    private function fees(float $revenue, float $gross, int $orders, int $units): float
    {
        $cfg = (array) config('services.etsy.fees', []);
        $fees = $revenue * (float) ($cfg['transaction_pct'] ?? 6.5) / 100
            + $gross * (float) ($cfg['processing_pct'] ?? 4.0) / 100 + $orders * (float) ($cfg['processing_fixed'] ?? 0.53)
            + $units * (float) ($cfg['listing'] ?? 0.20);

        return $fees * (1 + (float) ($cfg['vat_on_fees_pct'] ?? 20.0) / 100);
    }

    /** Products on sale on a day: active Etsy listings that had sold by then, or listings with no sales yet. */
    private function activeListings(?int $shopId = null): int
    {
        return count(array_filter($this->products, fn ($p) => $p->etsy_listing_id && ! $p->deleted_at
            && ($shopId === null || (int) $p->shop_id === $shopId)));
    }

    // ---------------------------------------------------------------- 01 overview + 16 dependence

    /** @return array<string, mixed> */
    private function overview(CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $prevStart, CarbonImmutable $prevEnd): array
    {
        $shopIds = array_values(array_unique(array_filter(array_map(fn ($o) => $o['shop_id'], $this->orders))));
        sort($shopIds);
        $shopNames = DB::table('shops')->whereIn('id', $shopIds)->pluck('name', 'id');

        $columns = [];
        foreach ($shopIds as $sid) {
            $columns[] = ['shop_id' => $sid, 'name' => $shopNames[$sid] ?? ('#'.$sid), ...$this->periodFigures($start, $end, $prevStart, $prevEnd, $sid)];
        }
        if (count($shopIds) > 1 || $columns === []) {
            $columns[] = ['shop_id' => null, 'name' => 'Всего', ...$this->periodFigures($start, $end, $prevStart, $prevEnd, null)];
        }

        return ['columns' => $columns, 'dependence' => $this->dependence($start, $end)];
    }

    /** @return array{current: array<string, mixed>, previous: array<string, mixed>} */
    private function periodFigures(CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $prevStart, CarbonImmutable $prevEnd, ?int $shopId): array
    {
        return [
            'current' => $this->figures($start, $end, $shopId),
            // All time has no earlier period: an empty object leaves the change lines blank.
            'previous' => $this->noCompare ? (object) [] : $this->figures($prevStart, $prevEnd, $shopId),
        ];
    }

    /** @return array<string, mixed> */
    private function figures(CarbonImmutable $from, CarbonImmutable $to, ?int $shopId): array
    {
        $orders = array_values(array_filter($this->orders, fn ($o) => ($shopId === null || $o['shop_id'] === $shopId) && $this->inRange($o['day'], $from, $to)));
        $revenue = array_sum(array_column($orders, 'revenue'));
        $gross = array_sum(array_column($orders, 'gross'));
        $units = array_sum(array_column($orders, 'units'));
        $fees = $this->fees($revenue, $gross, count($orders), $units);
        $listings = $this->activeListings($shopId);

        // Repeat buyers: bought in the period and had bought before (or twice within it).
        $seenBefore = [];
        foreach ($this->orders as $o) {
            if (($shopId === null || $o['shop_id'] === $shopId) && $o['day'] < $from->toDateString()) {
                $seenBefore[$o['buyer']] = true;
            }
        }
        $buyers = [];
        foreach ($orders as $o) {
            $buyers[$o['buyer']] = ($buyers[$o['buyer']] ?? 0) + 1;
        }
        $repeat = count(array_filter($buyers, fn ($n, $b) => $n > 1 || isset($seenBefore[$b]), ARRAY_FILTER_USE_BOTH));

        $payouts = (float) EtsyPayout::query()
            ->when($shopId, fn ($q) => $q->where('shop_id', $shopId))
            ->when(! $shopId && $this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->whereBetween('payout_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $newProducts = array_filter($this->firstSale, fn ($day, $pid) => ! $this->preTracking[$pid] && $this->inRange($day, $from, $to)
            && ($shopId === null || (int) ($this->products[$pid]->shop_id ?? 0) === $shopId), ARRAY_FILTER_USE_BOTH);

        return [
            'revenue' => $this->money($revenue),
            'gross' => $this->money($gross),
            'fees_est' => $this->money($fees),
            'profit_est' => $this->money($revenue - $fees),
            'payouts' => $this->money($payouts),
            'orders' => count($orders),
            'units' => $units,
            'avg_order' => $orders ? $this->money($revenue / count($orders)) : null,
            'active_listings' => $listings,
            'revenue_per_listing' => $listings ? $this->money($revenue / $listings) : null,
            'buyers' => count($buyers),
            'repeat_buyers_pct' => $this->pct($repeat, count($buyers)),
            'new_products' => count($newProducts),
            'per_day' => $this->money($revenue / max(1, $this->daysBetween($from->toDateString(), $to->toDateString()) + 1)),
        ];
    }

    /** @return array<string, mixed> */
    private function dependence(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $byProduct = [];
        $total = 0.0;
        $newRevenue = 0.0;
        $newByProduct = [];
        $d30 = $end->subDays(29)->toDateString();
        foreach ($this->items as $it) {
            if (! $this->inRange($it['day'], $start, $end)) {
                continue;
            }
            $total += $it['revenue'];
            if ($it['product_id']) {
                $byProduct[$it['product_id']] = ($byProduct[$it['product_id']] ?? 0) + $it['revenue'];
                $first = $this->firstSale[$it['product_id']];
                if (! $this->preTracking[$it['product_id']] && $first >= $d30) {
                    $newRevenue += $it['revenue'];
                    $newByProduct[$it['product_id']] = ($newByProduct[$it['product_id']] ?? 0) + $it['revenue'];
                }
            }
        }
        arsort($byProduct);
        arsort($newByProduct);
        $values = array_values($byProduct);
        $leaderId = array_key_first($byProduct);

        // Catalog without sales in the last 90 days, among products on sale for all of those 90 days.
        $d90 = $this->today->subDays(89)->toDateString();
        $eligible = array_filter($this->products, fn ($p) => $p->etsy_listing_id && ! $p->deleted_at
            && (! isset($this->firstSale[$p->id]) || $this->firstSale[$p->id] < $d90 || $this->preTracking[$p->id]));
        $idle = array_filter($eligible, fn ($p) => ! isset($this->lastSale[$p->id]) || $this->lastSale[$p->id] < $d90);
        uasort($idle, fn ($a, $b) => ($this->lastSale[$a->id] ?? '') <=> ($this->lastSale[$b->id] ?? ''));
        $neverSold = array_filter($eligible, fn ($p) => ! isset($this->lastSale[$p->id]));

        return [
            'revenue' => $this->money($total),
            'leader' => $leaderId ? ['product_id' => $leaderId, 'name' => $this->products[$leaderId]->name ?? '#'.$leaderId, 'share' => $this->pct($values[0], $total)] : null,
            'top5_share' => $this->pct(array_sum(array_slice($values, 0, 5)), $total),
            'top10_share' => $this->pct(array_sum(array_slice($values, 0, 10)), $total),
            'leader_half_drop_pct' => $values ? $this->pct($values[0] / 2, $total) : null,
            'new_30d_share' => $this->pct($newRevenue, $total),
            'idle_90d' => count($idle),
            'idle_90d_of' => count($eligible),
            'idle_90d_pct' => $this->pct(count($idle), count($eligible)),
            'never_sold' => count($neverSold),
            'top_list' => array_map(fn ($pid) => ['product_id' => $pid, 'name' => $this->products[$pid]->name ?? '#'.$pid, 'revenue' => $this->money($byProduct[$pid]), 'share' => $this->pct($byProduct[$pid], $total)], array_slice(array_keys($byProduct), 0, 10)),
            'new_list' => array_map(fn ($pid) => ['product_id' => $pid, 'name' => $this->products[$pid]->name ?? '#'.$pid, 'first_sale' => $this->firstSale[$pid], 'revenue' => $this->money($newByProduct[$pid]), 'share' => $this->pct($newByProduct[$pid], $total)], array_keys($newByProduct)),
            'idle_list' => array_values(array_map(fn ($p) => ['product_id' => $p->id, 'name' => $p->name, 'last_sale' => $this->lastSale[$p->id] ?? null, 'days_idle' => isset($this->lastSale[$p->id]) ? $this->daysBetween($this->lastSale[$p->id], $this->today->toDateString()) : null], $idle)),
        ];
    }

    // ---------------------------------------------------------------- 03 product card + 07 ABC–XYZ

    /** @return array<string, mixed> */
    private function productTable(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $today = $this->today->toDateString();
        $abcFrom = $this->today->startOfMonth()->subMonths(6);
        $abcTo = $this->today->startOfMonth()->subDay();
        $months = [];
        for ($m = $abcFrom; $m->lte($abcTo); $m = $m->addMonth()) {
            $months[] = $m->format('Y-m');
        }

        $rows = [];
        foreach ($this->products as $p) {
            $rows[$p->id] = [
                'product_id' => $p->id,
                'name' => $p->name,
                'shop' => $p->shop_name,
                'shop_id' => $p->shop_id,
                'category' => $p->category,
                'collection' => $p->collection,
                'is_bundle' => (bool) $p->is_bundle,
                'deleted' => (bool) $p->deleted_at,
                'price' => $p->price !== null ? (float) $p->price : null,
                'first_sale' => $this->firstSale[$p->id] ?? null,
                'last_sale' => $this->lastSale[$p->id] ?? null,
                'pre_tracking' => $this->preTracking[$p->id] ?? false,
                'units_all' => 0, 'revenue_all' => 0.0,
                'units_window' => 0, 'revenue_window' => 0.0,
                'revenue_30' => 0.0, 'units_30' => 0, 'revenue_90' => 0.0,
                'first_30' => 0.0, 'first_90' => 0.0,
                'abc_revenue' => 0.0,
                'monthly_units' => array_fill_keys($months, 0),
            ];
        }

        $d30 = $this->today->subDays(29)->toDateString();
        $d90 = $this->today->subDays(89)->toDateString();
        foreach ($this->items as $it) {
            $pid = $it['product_id'];
            if (! $pid || ! isset($rows[$pid])) {
                continue;
            }
            $r = &$rows[$pid];
            $r['units_all'] += $it['units'];
            $r['revenue_all'] += $it['revenue'];
            if ($this->inRange($it['day'], $start, $end)) {
                $r['units_window'] += $it['units'];
                $r['revenue_window'] += $it['revenue'];
            }
            if ($it['day'] >= $d30) {
                $r['revenue_30'] += $it['revenue'];
                $r['units_30'] += $it['units'];
            }
            if ($it['day'] >= $d90) {
                $r['revenue_90'] += $it['revenue'];
            }
            $age = $this->daysBetween($r['first_sale'], $it['day']);
            if ($age < 30) {
                $r['first_30'] += $it['revenue'];
            }
            if ($age < 90) {
                $r['first_90'] += $it['revenue'];
            }
            $month = substr($it['day'], 0, 7);
            if (isset($r['monthly_units'][$month])) {
                $r['monthly_units'][$month] += $it['units'];
                $r['abc_revenue'] += $it['revenue'];
            }
            unset($r);
        }

        // ABC by revenue of the last 6 full months; XYZ by how steady the monthly units are.
        $abcTotal = array_sum(array_column($rows, 'abc_revenue'));
        $sorted = $rows;
        uasort($sorted, fn ($a, $b) => $b['abc_revenue'] <=> $a['abc_revenue']);
        $acc = 0.0;
        $abc = [];
        foreach ($sorted as $pid => $r) {
            if ($r['abc_revenue'] <= 0) {
                $abc[$pid] = null;

                continue;
            }
            $before = $acc;
            $acc += $r['abc_revenue'];
            $abc[$pid] = $abcTotal > 0 && $before / $abcTotal < 0.80 ? 'A' : ($before / $abcTotal < 0.95 ? 'B' : 'C');
        }

        $out = [];
        foreach ($rows as $pid => $r) {
            $first = $r['first_sale'];
            $age = $first ? $this->daysBetween($first, $today) + 1 : null;
            $isNew = $first && ! $r['pre_tracking'] && $age <= 90;

            // Steadiness only over full months since launch, and only with 3+ of them: a launch month is always odd.
            $firstMonth = $first && ! $r['pre_tracking'] ? substr($first, 0, 7) : '0000-00';
            $vals = array_values(array_filter($r['monthly_units'], fn ($month) => $month > $firstMonth, ARRAY_FILTER_USE_KEY));
            $xyz = null;
            $cv = null;
            if (! $isNew && $r['abc_revenue'] > 0 && count($vals) >= 3) {
                $mean = array_sum($vals) / count($vals);
                $var = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $vals)) / count($vals);
                $cv = $mean > 0 ? sqrt($var) / $mean : null;
                $xyz = $cv === null ? null : ($cv <= 0.5 ? 'X' : ($cv <= 1.0 ? 'Y' : 'Z'));
            }

            $out[] = [
                'product_id' => $r['product_id'],
                'name' => $r['name'],
                'shop' => $r['shop'],
                'shop_id' => $r['shop_id'],
                'category' => $r['category'],
                'collection' => $r['collection'],
                'is_bundle' => $r['is_bundle'],
                'deleted' => $r['deleted'],
                'price' => $r['price'],
                'first_sale' => $first,
                'last_sale' => $r['last_sale'],
                'pre_tracking' => $r['pre_tracking'],
                'days_on_sale' => $age,
                'units_all' => $r['units_all'],
                'revenue_all' => $this->money($r['revenue_all']),
                'units_window' => $r['units_window'],
                'revenue_window' => $this->money($r['revenue_window']),
                'units_30' => $r['units_30'],
                'revenue_30' => $this->money($r['revenue_30']),
                'revenue_90' => $this->money($r['revenue_90']),
                'per_day' => $age ? $this->money($r['revenue_all'] / $age) : null,
                // Launch results only when the product is known from its very first sale and old enough.
                'first_30' => ! $r['pre_tracking'] && $age >= 30 ? $this->money($r['first_30']) : null,
                'first_90' => ! $r['pre_tracking'] && $age >= 90 ? $this->money($r['first_90']) : null,
                'abc' => $abc[$pid] ?? null,
                'xyz' => $xyz,
                'cv' => $cv !== null ? round($cv, 2) : null,
                'is_new' => (bool) $isNew,
                'months_without_sales' => count(array_filter($vals, fn ($u) => $u === 0)),
                'xyz_months' => count($vals),
            ];
        }

        $matrix = [];
        foreach ($out as $r) {
            if ($r['abc'] && $r['xyz']) {
                $key = $r['abc'].$r['xyz'];
                $matrix[$key] ??= ['count' => 0, 'revenue' => 0.0];
                $matrix[$key]['count']++;
                $matrix[$key]['revenue'] += $abcTotal > 0 ? (float) $r['revenue_all'] : 0;
            }
        }

        return [
            'rows' => $out,
            'abc_period' => ['from' => $abcFrom->toDateString(), 'to' => $abcTo->toDateString(), 'months' => count($months)],
            'matrix' => array_map(fn ($c) => ['count' => $c['count']], $matrix),
        ];
    }

    // ---------------------------------------------------------------- 05 categories and collections

    /** @return list<array<string, mixed>> */
    private function groups(string $field, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $byProduct = [];
        foreach ($this->items as $it) {
            if ($it['product_id'] && $this->inRange($it['day'], $start, $end)) {
                $byProduct[$it['product_id']] = ($byProduct[$it['product_id']] ?? 0) + $it['revenue'];
            }
        }

        $groups = [];
        foreach ($this->products as $p) {
            if (! $p->etsy_listing_id || $p->deleted_at) {
                if (! isset($byProduct[$p->id])) {
                    continue;
                }
            }
            $name = $p->{$field} ?: ($field === 'category' ? 'Без категории' : 'Без коллекции');
            $groups[$name] ??= ['name' => $name, 'products' => 0, 'sold' => 0, 'revenues' => [], 'leader' => null];
            $groups[$name]['products']++;
            $rev = (float) ($byProduct[$p->id] ?? 0);
            $groups[$name]['revenues'][$p->id] = $rev;
            if ($rev > 0) {
                $groups[$name]['sold']++;
            }
        }

        $days = $this->daysBetween($start->toDateString(), $end->toDateString()) + 1;
        $out = [];
        foreach ($groups as $g) {
            $revs = $g['revenues'];
            $total = array_sum($revs);
            arsort($revs);
            $leaderId = array_key_first($revs);
            $leaderRev = $leaderId ? $revs[$leaderId] : 0;
            $n = count($revs);
            $out[] = [
                'name' => $g['name'],
                'products' => $g['products'],
                'sold' => $g['sold'],
                'revenue' => $this->money($total),
                'revenue_30d' => $this->money($total / $days * 30),
                'per_product' => $n ? $this->money($total / $n) : null,
                'median' => $this->money($this->median(array_values($revs))),
                'without_leader' => $n > 1 ? $this->money(($total - $leaderRev) / ($n - 1)) : null,
                'leader' => $leaderRev > 0 ? ['product_id' => $leaderId, 'name' => $this->products[$leaderId]->name ?? '', 'share' => $this->pct($leaderRev, $total)] : null,
            ];
        }
        usort($out, fn ($a, $b) => $b['per_product'] <=> $a['per_product']);

        return $out;
    }

    // ---------------------------------------------------------------- 06 cohorts and catalog age

    /** @return array<string, mixed> */
    private function cohorts(): array
    {
        $periods = [[0, 29], [30, 59], [60, 89], [90, 119]];
        $today = $this->today->toDateString();
        $revByAge = [];
        foreach ($this->items as $it) {
            $pid = $it['product_id'];
            if (! $pid || $this->preTracking[$pid]) {
                continue;
            }
            $age = $this->daysBetween($this->firstSale[$pid], $it['day']);
            foreach ($periods as $i => [$a, $b]) {
                if ($age >= $a && $age <= $b) {
                    $revByAge[$pid][$i] = ($revByAge[$pid][$i] ?? 0) + $it['revenue'];
                }
            }
        }

        $cohorts = [];
        $overall = ['sums' => [0, 0, 0, 0], 'counts' => [0, 0, 0, 0]];
        foreach ($this->firstSale as $pid => $day) {
            if ($this->preTracking[$pid]) {
                continue;
            }
            $month = substr($day, 0, 7);
            $cohorts[$month] ??= ['month' => $month, 'products' => 0, 'sums' => [0, 0, 0, 0], 'counts' => [0, 0, 0, 0], 'names' => [], 'items' => []];
            $cohorts[$month]['products']++;
            $cohorts[$month]['names'][] = $this->products[$pid]->name ?? '#'.$pid;
            $age = $this->daysBetween($day, $today);
            $own = [];
            foreach ($periods as $i => [, $b]) {
                if ($age >= $b) { // the whole 30-day period has passed
                    $cohorts[$month]['sums'][$i] += $revByAge[$pid][$i] ?? 0;
                    $cohorts[$month]['counts'][$i]++;
                    $overall['sums'][$i] += $revByAge[$pid][$i] ?? 0;
                    $overall['counts'][$i]++;
                    $own[] = $this->money($revByAge[$pid][$i] ?? 0);
                } else {
                    $own[] = null;
                }
            }
            $cohorts[$month]['items'][] = ['product_id' => $pid, 'name' => $this->products[$pid]->name ?? '#'.$pid, 'first_sale' => $day, 'periods' => $own];
        }
        ksort($cohorts);

        $rows = array_map(fn ($c) => [
            'month' => $c['month'],
            'products' => $c['products'],
            'names' => $c['names'],
            'items' => (function ($items) { usort($items, fn ($a, $b) => ($b['periods'][0] ?? -1) <=> ($a['periods'][0] ?? -1)); return $items; })($c['items']),
            'periods' => array_map(fn ($i) => $c['counts'][$i] ? $this->money($c['sums'][$i] / $c['counts'][$i]) : null, [0, 1, 2, 3]),
            'complete' => $c['counts'],
        ], array_values($cohorts));

        $preCount = count(array_filter($this->preTracking));

        $typical = array_map(fn ($i) => ['avg' => $overall['counts'][$i] ? $this->money($overall['sums'][$i] / $overall['counts'][$i]) : null, 'products' => $overall['counts'][$i]], [0, 1, 2, 3]);

        return ['rows' => $rows, 'pre_tracking_products' => $preCount, 'typical' => $typical];
    }

    /** @return list<array<string, mixed>> */
    private function ageGroups(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $groups = [
            ['key' => 'lt30', 'label' => 'До 30 дней', 'sum' => 0.0],
            ['key' => '31_90', 'label' => '31–90 дней', 'sum' => 0.0],
            ['key' => '91_180', 'label' => '91–180 дней', 'sum' => 0.0],
            ['key' => 'gt180', 'label' => 'Старше 180 дней', 'sum' => 0.0],
        ];
        $total = 0.0;
        foreach ($this->items as $it) {
            if (! $it['product_id'] || ! $this->inRange($it['day'], $start, $end)) {
                continue;
            }
            $pid = $it['product_id'];
            // Catalog from before tracking counts as old: it was on sale before the first e-mail.
            $age = $this->preTracking[$pid] ? 9999 : $this->daysBetween($this->firstSale[$pid], $it['day']);
            $i = $age < 30 ? 0 : ($age <= 90 ? 1 : ($age <= 180 ? 2 : 3));
            $groups[$i]['sum'] += $it['revenue'];
            $total += $it['revenue'];
        }

        return array_map(fn ($g) => ['key' => $g['key'], 'label' => $g['label'], 'revenue' => $this->money($g['sum']), 'share' => $this->pct($g['sum'], $total)], $groups);
    }

    // ---------------------------------------------------------------- 08 discounts

    /** @return array<string, mixed> */
    private function discounts(): array
    {
        // Each day gets the discount most of its orders had (rounded to 5%); days are then compared by level.
        $from = $this->today->subDays(364)->toDateString();
        $days = [];
        foreach ($this->orders as $o) {
            if ($o['day'] < $from || $o['day'] >= $this->today->toDateString()) {
                continue; // today is not over yet
            }
            $d = &$days[$o['day']];
            $d ??= ['orders' => 0, 'revenue' => 0.0, 'levels' => []];
            $d['orders']++;
            $d['revenue'] += $o['revenue'];
            $level = $o['discount_pct'] === null ? null : (int) (round($o['discount_pct'] / 5) * 5);
            if ($level !== null) {
                $d['levels'][$level] = ($d['levels'][$level] ?? 0) + 1;
            }
            unset($d);
        }

        $levels = [];
        foreach ($days as $day => $d) {
            if (! $d['levels']) {
                continue;
            }
            arsort($d['levels']);
            $level = array_key_first($d['levels']);
            $weekday = (int) CarbonImmutable::parse($day, $this->tz)->dayOfWeekIso;
            $levels[$level] ??= ['level' => $level, 'days' => 0, 'orders' => 0, 'revenue' => 0.0, 'weekdays' => array_fill(1, 7, 0)];
            $levels[$level]['days']++;
            $levels[$level]['orders'] += $d['orders'];
            $levels[$level]['revenue'] += $d['revenue'];
            $levels[$level]['weekdays'][$weekday]++;
        }
        ksort($levels);

        $base = null;
        $rows = [];
        foreach ($levels as $l) {
            $perDay = $l['revenue'] / $l['days'];
            $rows[] = [
                'level' => $l['level'],
                'days' => $l['days'],
                'orders_per_day' => round($l['orders'] / $l['days'], 1),
                'revenue_per_day' => $this->money($perDay),
                'avg_order' => $l['orders'] ? $this->money($l['revenue'] / $l['orders']) : null,
                'weekdays' => array_values($l['weekdays']),
            ];
        }

        return ['from' => $from, 'to' => $this->today->subDay()->toDateString(), 'rows' => $rows];
    }

    // ---------------------------------------------------------------- 11 returning customers

    /** @return array<string, mixed> */
    private function customers(): array
    {
        $byBuyer = [];
        foreach ($this->orders as $o) {
            $byBuyer[$o['buyer']][] = $o;
        }

        $today = $this->today->toDateString();
        $repeaters = 0;
        $gaps = [];
        $within = ['30' => 0, '60' => 0, '90' => 0, '180' => 0];
        $eligible = ['30' => 0, '60' => 0, '90' => 0, '180' => 0];
        $first = [];
        foreach ($byBuyer as $buyer => $orders) {
            $firstOrder = $orders[0];
            $age = $this->daysBetween($firstOrder['day'], $today);
            $second = $orders[1] ?? null;
            if ($second) {
                $repeaters++;
                $gaps[] = (float) $this->daysBetween($firstOrder['day'], $second['day']);
            }
            foreach ($within as $k => $_) {
                if ($age >= (int) $k) {
                    $eligible[$k]++;
                    if ($second && $this->daysBetween($firstOrder['day'], $second['day']) <= (int) $k) {
                        $within[$k]++;
                    }
                }
            }

            // Groups by first purchase, only buyers watched for a full 90 days.
            if ($age < 90) {
                continue;
            }
            $value90 = 0.0;
            foreach ($orders as $o) {
                if ($this->daysBetween($firstOrder['day'], $o['day']) <= 90) {
                    $value90 += $o['revenue'];
                }
            }
            $returned = $second && $this->daysBetween($firstOrder['day'], $second['day']) <= 90;
            foreach ($firstOrder['products'] as $pid) {
                $first[$pid] ??= ['customers' => 0, 'returned' => 0, 'value' => 0.0];
                $first[$pid]['customers']++;
                $first[$pid]['returned'] += $returned ? 1 : 0;
                $first[$pid]['value'] += $value90;
            }
        }

        $byFirst = [];
        foreach ($first as $pid => $f) {
            if ($f['customers'] < 10) {
                continue;
            }
            $byFirst[] = [
                'product_id' => $pid,
                'name' => $this->products[$pid]->name ?? '#'.$pid,
                'customers' => $f['customers'],
                'returned' => $f['returned'],
                'returned_pct' => $this->pct($f['returned'], $f['customers']),
                'value_90' => $this->money($f['value'] / $f['customers']),
            ];
        }
        usort($byFirst, fn ($a, $b) => $b['returned_pct'] <=> $a['returned_pct'] ?: $b['customers'] <=> $a['customers']);

        $orderCount = count($this->orders);

        return [
            'buyers' => count($byBuyer),
            'repeat_buyers' => $repeaters,
            'repeat_pct' => $this->pct($repeaters, count($byBuyer)),
            'median_days_to_second' => $gaps ? (int) round($this->median($gaps)) : null,
            'returned_within' => array_map(fn ($k) => ['days' => (int) $k, 'pct' => $this->pct($within[$k], $eligible[$k]), 'base' => $eligible[$k]], array_keys($within)),
            'value_per_buyer' => $this->money(array_sum(array_column($this->orders, 'revenue')) / max(1, count($byBuyer))),
            'patterns_per_order' => $orderCount ? round(array_sum(array_column($this->orders, 'units')) / $orderCount, 2) : null,
            'multi_item_orders_pct' => $this->pct(count(array_filter($this->orders, fn ($o) => count($o['products']) > 1)), $orderCount),
            'by_first_product' => $byFirst,
        ];
    }

    // ---------------------------------------------------------------- 12 bought together

    /** @return array<string, mixed> */
    private function pairs(): array
    {
        // Per buyer: products in the same order, and products bought later.
        $buyersOf = [];
        $sameOrder = [];
        $later = [];
        $byBuyer = [];
        foreach ($this->orders as $o) {
            $byBuyer[$o['buyer']][] = $o;
        }
        foreach ($byBuyer as $buyer => $orders) {
            $seen = [];
            foreach ($orders as $o) {
                foreach ($o['products'] as $a) {
                    foreach ($o['products'] as $b) {
                        if ($a !== $b) {
                            $sameOrder[$a][$b][$buyer] = true;
                        }
                    }
                    foreach ($seen as $prev => $_) {
                        if ($prev !== $a && ! in_array($prev, $o['products'], true)) {
                            $later[$prev][$a][$buyer] = true;
                        }
                    }
                }
                foreach ($o['products'] as $p) {
                    $seen[$p] = true;
                    $buyersOf[$p][$buyer] = true;
                }
            }
        }

        $totalBuyers = max(1, count($byBuyer));
        $rows = [];
        foreach ($buyersOf as $a => $aBuyers) {
            $na = count($aBuyers);
            if ($na < 10) {
                continue;
            }
            $targets = array_unique([...array_keys($sameOrder[$a] ?? []), ...array_keys($later[$a] ?? [])]);
            foreach ($targets as $b) {
                $same = count($sameOrder[$a][$b] ?? []);
                $after = count($later[$a][$b] ?? []);
                $both = count(($sameOrder[$a][$b] ?? []) + ($later[$a][$b] ?? []));
                if ($both < 3) {
                    continue;
                }
                $confidence = $both / $na;
                $baseRate = count($buyersOf[$b]) / $totalBuyers;
                $rows[] = [
                    'a' => ['product_id' => $a, 'name' => $this->products[$a]->name ?? '#'.$a],
                    'b' => ['product_id' => $b, 'name' => $this->products[$b]->name ?? '#'.$b],
                    'buyers_a' => $na,
                    'both' => $both,
                    'same_order' => $same,
                    'later' => $after,
                    'confidence' => round($confidence * 100, 1),
                    'lift' => $baseRate > 0 ? round($confidence / $baseRate, 1) : null,
                ];
            }
        }
        usort($rows, fn ($x, $y) => $y['both'] <=> $x['both'] ?: $y['confidence'] <=> $x['confidence']);

        return ['rows' => array_slice($rows, 0, 40), 'min_buyers' => 10, 'min_both' => 3];
    }

    // ---------------------------------------------------------------- 02 / 09 finance from statements

    /** @return array<string, mixed> */
    private function finance(): array
    {
        $lines = DB::table('etsy_statement_lines')
            ->when($this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->selectRaw('shop_id, month, category, SUM(net) net, SUM(amount) amount, COUNT(*) n, MIN(line_date) first_day, MAX(line_date) last_day')
            ->groupBy('shop_id', 'month', 'category')
            ->get();
        $shops = DB::table('shops')->pluck('name', 'id');
        $deposits = DB::table('etsy_statement_lines')->where('category', 'deposit')
            ->when($this->shopId, fn ($q) => $q->where('shop_id', $this->shopId))
            ->get(['shop_id', 'month', 'title']);

        $rows = [];
        foreach ($lines as $l) {
            $key = $l->shop_id.'|'.$l->month;
            $rows[$key] ??= ['shop_id' => (int) $l->shop_id, 'shop' => $shops[$l->shop_id] ?? '', 'month' => $l->month, 'first_day' => $l->first_day, 'last_day' => $l->last_day, 'c' => []];
            $rows[$key]['c'][$l->category] = (float) $l->net;
            $rows[$key]['first_day'] = min($rows[$key]['first_day'], $l->first_day);
            $rows[$key]['last_day'] = max($rows[$key]['last_day'], $l->last_day);
            if ($l->category === 'sale') {
                $rows[$key]['sales_count'] = (int) $l->n;
            }
        }
        foreach ($deposits as $d) {
            $key = $d->shop_id.'|'.$d->month;
            if (isset($rows[$key]) && preg_match('/\$?([\d,]+\.\d{2})/', $d->title, $m)) {
                $rows[$key]['deposits'] = ($rows[$key]['deposits'] ?? 0) + (float) str_replace(',', '', $m[1]);
            }
        }

        $out = [];
        foreach ($rows as $r) {
            $c = $r['c'];
            $g = fn ($k) => round((float) ($c[$k] ?? 0), 2);
            $revenue = $g('sale') + $g('buyer_tax');
            $fees = $g('transaction') + $g('processing') + $g('listing');
            $ads = $g('ads') + $g('offsite');
            $net = round(array_sum(array_map(fn ($k, $v) => $k === 'deposit' ? 0 : $v, array_keys($c), $c)), 2);
            $out[] = [
                'shop_id' => $r['shop_id'], 'shop' => $r['shop'], 'month' => $r['month'],
                'first_day' => $r['first_day'], 'last_day' => $r['last_day'],
                'complete' => substr($r['last_day'], 0, 7) === $r['month'] && CarbonImmutable::parse($r['last_day'])->isLastOfMonth(),
                'orders' => $r['sales_count'] ?? 0,
                'revenue' => round($revenue, 2),
                'transaction' => $g('transaction'), 'processing' => $g('processing'), 'listing' => $g('listing'),
                'ads' => $g('ads'), 'offsite' => $g('offsite'), 'subscription' => $g('subscription'),
                'bonus' => $g('bonus'), 'refund' => $g('refund'), 'other' => $g('other'),
                'net' => $net,
                'fees_pct' => $this->pct(-$fees, $revenue),
                'ads_pct' => $this->pct(-$ads, $revenue),
                'net_pct' => $this->pct($net, $revenue),
                'deposits' => round((float) ($r['deposits'] ?? 0), 2),
            ];
        }
        usort($out, fn ($a, $b) => [$b['month'], $a['shop_id']] <=> [$a['month'], $b['shop_id']]);

        return ['rows' => $out];
    }

    /** Main image thumbnail of every product, for previews in the lists. @return array<int, string> */
    private function thumbs(): array
    {
        $thumbs = [];
        Media::query()
            ->where('mediable_type', (new Product)->getMorphClass())
            ->where('role', 'main')
            ->whereIn('mediable_id', array_keys($this->products))
            ->orderBy('id')
            ->get()
            ->each(function (Media $m) use (&$thumbs) {
                $thumbs[$m->mediable_id] ??= $m->thumb_url;
            });

        return $thumbs;
    }

    // ---------------------------------------------------------------- 13 countries

    /** @return array<string, mixed> */
    private function countries(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $byBuyerOrders = [];
        foreach ($this->orders as $o) {
            $byBuyerOrders[$o['buyer']] = ($byBuyerOrders[$o['buyer']] ?? 0) + 1;
        }
        $rows = [];
        $known = 0;
        $inWindow = 0;
        $from = null;
        $to = null;
        foreach ($this->orders as $o) {
            if ($o['country']) {
                $from = $from === null || $o['day'] < $from ? $o['day'] : $from;
                $to = $to === null || $o['day'] > $to ? $o['day'] : $to;
            }
            if (! $this->inRange($o['day'], $start, $end)) {
                continue;
            }
            $inWindow++;
            if (! $o['country']) {
                continue;
            }
            $known++;
            $c = &$rows[$o['country']];
            $c ??= ['country' => $o['country'], 'orders' => 0, 'revenue' => 0.0, 'buyers' => [], 'discount_sum' => 0.0, 'discount_n' => 0];
            $c['orders']++;
            $c['revenue'] += $o['revenue'];
            $c['buyers'][$o['buyer']] = true;
            unset($c);
        }
        $total = array_sum(array_column($rows, 'revenue'));
        $out = array_map(function ($c) use ($byBuyerOrders, $total) {
            $buyers = array_keys($c['buyers']);
            $repeat = count(array_filter($buyers, fn ($b) => ($byBuyerOrders[$b] ?? 0) > 1));

            return [
                'country' => $c['country'],
                'orders' => $c['orders'],
                'revenue' => $this->money($c['revenue']),
                'share' => $this->pct($c['revenue'], $total),
                'avg_order' => $this->money($c['revenue'] / $c['orders']),
                'buyers' => count($buyers),
                'repeat_pct' => $this->pct($repeat, count($buyers)),
            ];
        }, array_values($rows));
        usort($out, fn ($a, $b) => $b['revenue'] <=> $a['revenue']);

        return ['rows' => $out, 'orders_with_country' => $known, 'orders_total' => $inWindow, 'from' => $from, 'to' => $to];
    }

    // ---------------------------------------------------------------- 17 forecast

    /** @return array<string, mixed> */
    private function forecast(): array
    {
        $d90 = $this->today->subDays(90)->toDateString();
        $revenue90 = 0.0;
        foreach ($this->items as $it) {
            if ($it['day'] >= $d90 && $it['day'] < $this->today->toDateString()) {
                $revenue90 += $it['revenue'];
            }
        }
        $listings = $this->activeListings($this->shopId);
        $monthly = $revenue90 / 90 * 30;

        // New patterns per month: first sales over the last 6 full months (catalog from before tracking excluded).
        $from = $this->today->startOfMonth()->subMonths(6)->toDateString();
        $to = $this->today->startOfMonth()->toDateString();
        $launched = count(array_filter($this->firstSale, fn ($d, $pid) => ! $this->preTracking[$pid] && $d >= $from && $d < $to, ARRAY_FILTER_USE_BOTH));

        return [
            'monthly_revenue' => $this->money($monthly),
            'active_listings' => $listings,
            'per_listing_month' => $listings ? $this->money($monthly / $listings) : null,
            'launches_per_month' => round($launched / 6, 1),
        ];
    }
}
