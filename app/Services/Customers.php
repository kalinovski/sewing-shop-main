<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\EtsyOrder;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the customers table in step with the orders.
 *
 * Etsy: every order from the sale e-mails counts. Revenue = paid after discounts, without tax.
 * Site: paid orders count (not pending, cancelled or fully refunded). Revenue = money charged (`total`)
 * minus refunded lines; what was covered by a gift card is not counted again, since the card itself was
 * bought for money.
 */
class Customers
{
    /** A new Etsy order: link it to its buyer and recount that buyer. */
    public function syncEtsyOrder(EtsyOrder $order): ?Customer
    {
        $email = Customer::normalizeEmail($order->buyer_email);
        if (! $email) {
            return null;
        }
        $customer = Customer::query()->firstOrCreate(['email' => $email]);
        if ($order->customer_id !== $customer->id) {
            $order->forceFill(['customer_id' => $customer->id])->saveQuietly();
        }
        $this->recount([$customer->id]);

        return $customer->refresh();
    }

    /** A paid (or refunded) site order: link it to its buyer and recount that buyer. */
    public function syncSiteOrder(Order $order): ?Customer
    {
        $email = Customer::normalizeEmail($order->email ?: $order->user?->email);
        if (! $email) {
            return null;
        }
        $customer = Customer::query()->firstOrCreate(['email' => $email]);
        if ($order->customer_id !== $customer->id) {
            $order->forceFill(['customer_id' => $customer->id])->saveQuietly();
        }
        $this->recount([$customer->id]);

        return $customer->refresh();
    }

    /** Everyone from scratch: new buyers added, every order linked, every total recounted. */
    public function rebuild(): array
    {
        $now = now();

        // New buyers from both kinds of orders.
        foreach ([
            DB::table('etsy_orders')->whereNotNull('buyer_email')->where('buyer_email', 'like', '%@%')->selectRaw('DISTINCT LOWER(TRIM(buyer_email)) AS email'),
            DB::table('orders')->whereIn('status', [Order::PAID, Order::REFUNDED])->where('email', 'like', '%@%')->selectRaw('DISTINCT LOWER(TRIM(email)) AS email'),
        ] as $source) {
            $known = DB::table('customers')->pluck('id', 'email');
            $new = $source->pluck('email')->filter(fn ($e) => ! isset($known[$e]))->unique()
                ->map(fn ($e) => ['email' => mb_substr($e, 0, 191), 'created_at' => $now, 'updated_at' => $now])->values();
            foreach ($new->chunk(500) as $chunk) {
                DB::table('customers')->insertOrIgnore($chunk->all());
            }
        }

        // Link the orders.
        DB::update('UPDATE etsy_orders o JOIN customers c ON c.email = LOWER(TRIM(o.buyer_email)) SET o.customer_id = c.id WHERE NOT (o.customer_id <=> c.id)');
        DB::update('UPDATE orders o JOIN customers c ON c.email = LOWER(TRIM(o.email)) SET o.customer_id = c.id WHERE NOT (o.customer_id <=> c.id)');

        $this->recount(null);

        return ['customers' => DB::table('customers')->count(), 'with_orders' => DB::table('customers')->where('orders_count', '>', 0)->count()];
    }

    /** @param  array<int, int>|null  $ids  null = everybody */
    public function recount(?array $ids): void
    {
        $where = $ids === null ? '' : ' AND customer_id IN ('.implode(',', array_map('intval', $ids ?: [0])).')';
        $whereC = $ids === null ? '' : ' WHERE c.id IN ('.implode(',', array_map('intval', $ids ?: [0])).')';
        $paid = "'".Order::PAID."'";

        DB::update("UPDATE customers c
            LEFT JOIN (
                SELECT customer_id, COUNT(*) AS n,
                    SUM(GREATEST(0, order_total - COALESCE(tax_amount, 0))) AS revenue,
                    SUM((SELECT COALESCE(SUM(quantity), 0) FROM etsy_order_items i WHERE i.order_id = etsy_orders.id)) AS items,
                    MIN(COALESCE(order_datetime, email_datetime)) AS first_at,
                    MAX(COALESCE(order_datetime, email_datetime)) AS last_at,
                    SUBSTRING_INDEX(GROUP_CONCAT(buyer_username ORDER BY COALESCE(order_datetime, email_datetime) DESC SEPARATOR '\\n'), '\\n', 1) AS username,
                    SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(ship_country, '') ORDER BY COALESCE(order_datetime, email_datetime) DESC SEPARATOR '\\n'), '\\n', 1) AS country
                FROM etsy_orders WHERE customer_id IS NOT NULL{$where} GROUP BY customer_id
            ) e ON e.customer_id = c.id
            LEFT JOIN (
                SELECT customer_id, COUNT(*) AS n,
                    SUM(GREATEST(0, total - (SELECT COALESCE(SUM(COALESCE(r.paid_amount, r.price)), 0) FROM order_items r WHERE r.order_id = orders.id AND r.refunded_at IS NOT NULL))) AS revenue,
                    SUM((SELECT COUNT(*) FROM order_items i WHERE i.order_id = orders.id AND i.refunded_at IS NULL)) AS items,
                    MIN(paid_at) AS first_at, MAX(paid_at) AS last_at,
                    MAX(user_id) AS user_id,
                    SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(name, '') ORDER BY paid_at DESC SEPARATOR '\\n'), '\\n', 1) AS name
                FROM orders WHERE customer_id IS NOT NULL AND status = {$paid}{$where} GROUP BY customer_id
            ) s ON s.customer_id = c.id
            SET c.etsy_orders = COALESCE(e.n, 0),
                c.etsy_items = COALESCE(e.items, 0),
                c.etsy_revenue = ROUND(COALESCE(e.revenue, 0), 2),
                c.site_orders = COALESCE(s.n, 0),
                c.site_items = COALESCE(s.items, 0),
                c.site_revenue = ROUND(COALESCE(s.revenue, 0), 2),
                c.orders_count = COALESCE(e.n, 0) + COALESCE(s.n, 0),
                c.items_count = COALESCE(e.items, 0) + COALESCE(s.items, 0),
                c.revenue = ROUND(COALESCE(e.revenue, 0) + COALESCE(s.revenue, 0), 2),
                c.first_order_at = LEAST(COALESCE(e.first_at, s.first_at), COALESCE(s.first_at, e.first_at)),
                c.last_order_at = GREATEST(COALESCE(e.last_at, s.last_at), COALESCE(s.last_at, e.last_at)),
                c.first_source = CASE WHEN e.first_at IS NULL AND s.first_at IS NULL THEN NULL
                    WHEN s.first_at IS NULL OR (e.first_at IS NOT NULL AND e.first_at <= s.first_at) THEN 'etsy' ELSE 'site' END,
                c.etsy_username = COALESCE(e.username, c.etsy_username),
                c.country = COALESCE(e.country, c.country),
                c.name = COALESCE(s.name, c.name),
                c.user_id = COALESCE(s.user_id, c.user_id, (SELECT u.id FROM users u WHERE LOWER(u.email) = c.email LIMIT 1)),
                c.updated_at = NOW()".$whereC);
    }

    /** Every order of one buyer, Etsy and site together, newest first — for the buyer popup. */
    public function history(Customer $customer): array
    {
        $tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');
        $appTz = (string) config('app.timezone', 'UTC');
        $at = fn ($v) => $v ? \Carbon\CarbonImmutable::parse($v, $appTz)->setTimezone($tz)->format('Y-m-d H:i') : null;
        $shopNames = DB::table('shops')->pluck('name', 'id');

        $etsy = DB::table('etsy_orders')->where('customer_id', $customer->id)
            ->get(['id', 'shop_id', 'etsy_order_id', 'order_datetime', 'email_datetime', 'order_total', 'tax_amount', 'discount_code', 'ship_country']);
        $etsyItems = DB::table('etsy_order_items')->whereIn('order_id', $etsy->pluck('id'))
            ->get(['order_id', 'product_id', 'product_name', 'quantity'])->groupBy('order_id');

        $site = DB::table('orders')->where('customer_id', $customer->id)->whereIn('status', [Order::PAID, Order::REFUNDED])
            ->get(['id', 'number', 'kind', 'status', 'paid_at', 'total', 'discount', 'gift_card_amount', 'meta']);
        $siteItems = DB::table('order_items')->whereIn('order_id', $site->pluck('id'))
            ->get(['order_id', 'product_id', 'product_name', 'refunded_at'])->groupBy('order_id');

        $productIds = $etsyItems->flatten()->pluck('product_id')->merge($siteItems->flatten()->pluck('product_id'))->filter()->unique();
        $products = \App\Models\Product::query()->withoutGlobalScopes()->withTrashed()->whereIn('id', $productIds)
            ->with(['media' => fn ($q) => $q->where('role', 'main')])->get(['id', 'name'])->keyBy('id');
        $item = function ($productId, $name, $qty, $refunded = false) use ($products) {
            $p = $productId ? ($products[$productId] ?? null) : null;

            return [
                'product_id' => $p?->id,
                'name' => $p ? $p->displayName(true) : $name,
                'thumb' => $p?->media->first()?->thumb_url,
                'quantity' => (int) $qty,
                'refunded' => $refunded,
            ];
        };

        $orders = collect()
            ->concat($etsy->map(fn ($o) => [
                'source' => 'etsy',
                'order_id' => (int) $o->id,
                'number' => $o->etsy_order_id,
                'sold_at' => $at($o->order_datetime ?? $o->email_datetime),
                'shop' => $shopNames[$o->shop_id] ?? null,
                'paid' => round(max(0, (float) $o->order_total - (float) $o->tax_amount), 2),
                'coupon' => $o->discount_code ?: null,
                'country' => $o->ship_country ?: null,
                'status' => null,
                'items' => ($etsyItems[$o->id] ?? collect())->map(fn ($i) => $item($i->product_id, $i->product_name, $i->quantity))->values(),
            ]))
            ->concat($site->map(function ($o) use ($siteItems, $item, $at) {
                $lines = $siteItems[$o->id] ?? collect();
                $refunded = $lines->whereNotNull('refunded_at')->count();
                $meta = json_decode((string) $o->meta, true) ?: [];

                return [
                    'source' => 'site',
                    'order_id' => (int) $o->id,
                    'number' => $o->number,
                    'sold_at' => $at($o->paid_at),
                    'shop' => 'Сайт',
                    'paid' => round((float) $o->total, 2),
                    'gift_card' => round((float) $o->gift_card_amount, 2),
                    'coupon' => $meta['coupon'] ?? null,
                    'country' => null,
                    'status' => $o->status === Order::REFUNDED ? 'возврат' : ($refunded ? 'частичный возврат' : null),
                    'kind' => $o->kind,
                    'items' => $lines->map(fn ($i) => $item($i->product_id, $o->kind === Order::KIND_GIFT_CARD ? 'Подарочный сертификат' : $i->product_name, 1, $i->refunded_at !== null))->values(),
                ];
            }))
            ->sortByDesc('sold_at')->values();

        return [
            'customer_id' => $customer->id,
            'username' => $customer->etsy_username,
            'name' => $customer->name,
            'email' => $customer->email,
            'has_account' => (bool) $customer->user_id,
            'orders' => $orders,
            'total_paid' => (float) $customer->revenue,
            'total_items' => (int) $customer->items_count,
            'etsy_orders' => (int) $customer->etsy_orders,
            'site_orders' => (int) $customer->site_orders,
            'countries' => $orders->pluck('country')->filter()->unique()->values(),
        ];
    }
}
