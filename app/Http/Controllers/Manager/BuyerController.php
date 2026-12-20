<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Customers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Покупатели: buyers from Etsy and the site (customers table, kept by App\Services\Customers). */
class BuyerController extends Controller
{
    private const SORTS = ['items' => 'items_count', 'orders' => 'orders_count', 'revenue' => 'revenue', 'last' => 'last_order_at', 'first' => 'first_order_at'];

    public function index(Request $request): JsonResponse
    {
        $sort = self::SORTS[$request->input('sort')] ?? 'revenue';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $source = in_array($request->input('source'), ['etsy', 'site', 'both', 'moved'], true) ? $request->input('source') : null;
        $shopId = $request->filled('shop_id') ? (int) $request->input('shop_id') : null;
        $search = trim((string) $request->input('q'));
        $perPage = 50;
        $page = max(1, (int) $request->input('page', 1));
        $tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');

        $query = Customer::query()
            ->where('orders_count', '>', 0)
            ->when($source === 'etsy', fn ($q) => $q->where('etsy_orders', '>', 0)->where('site_orders', 0))
            ->when($source === 'site', fn ($q) => $q->where('site_orders', '>', 0)->where('etsy_orders', 0))
            ->when($source === 'both', fn ($q) => $q->where('site_orders', '>', 0)->where('etsy_orders', '>', 0))
            // Came from Etsy, then bought on the site.
            ->when($source === 'moved', fn ($q) => $q->where('site_orders', '>', 0)->where('etsy_orders', '>', 0)->where('first_source', 'etsy'))
            ->when($request->boolean('repeat'), fn ($q) => $q->where('orders_count', '>', 1))
            ->when($shopId, fn ($q) => $q->whereExists(fn ($e) => $e->from('etsy_orders')->whereColumn('etsy_orders.customer_id', 'customers.id')->where('etsy_orders.shop_id', $shopId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('email', 'like', "%{$search}%")
                ->orWhere('etsy_username', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")));

        $summary = (clone $query)->toBase()->selectRaw('COUNT(*) AS buyers, SUM(orders_count > 1) AS repeat_buyers, SUM(orders_count) AS orders, SUM(revenue) AS revenue,
            SUM(site_orders > 0) AS site_buyers, SUM(site_orders > 0 AND etsy_orders > 0) AS both_buyers')->first();
        $total = (int) ($summary->buyers ?? 0);

        $rows = (clone $query)->orderBy($sort, $dir)->orderByDesc('revenue')->orderBy('id')->forPage($page, $perPage)->get();

        // Which Etsy shops each buyer bought in.
        $shopNames = DB::table('shops')->pluck('name', 'id');
        $shopsBy = DB::table('etsy_orders')->whereIn('customer_id', $rows->pluck('id'))->select('customer_id', 'shop_id')->distinct()->get()
            ->groupBy('customer_id')->map(fn ($g) => $g->pluck('shop_id')->map(fn ($id) => $shopNames[$id] ?? null)->filter()->values()->all());

        return response()->json([
            'data' => $rows->map(function (Customer $c) use ($shopsBy, $tz) {
                return [
                    'id' => $c->id,
                    'username' => $c->etsy_username,
                    'name' => $c->name,
                    'email' => $c->email,
                    'orders' => $c->orders_count,
                    'items' => $c->items_count,
                    'revenue' => (float) $c->revenue,
                    'avg_order' => $c->orders_count ? round($c->revenue / $c->orders_count, 2) : 0,
                    'etsy_orders' => $c->etsy_orders,
                    'site_orders' => $c->site_orders,
                    'site_revenue' => (float) $c->site_revenue,
                    'has_account' => (bool) $c->user_id,
                    'first' => $c->first_order_at?->setTimezone($tz)->toDateString(),
                    'last' => $c->last_order_at?->setTimezone($tz)->toDateString(),
                    'shops' => [...($shopsBy[$c->id] ?? []), ...($c->site_orders ? ['Сайт'] : [])],
                    'country' => $c->country,
                ];
            }),
            'meta' => [
                'total' => $total,
                'page' => $page,
                'last_page' => max(1, (int) ceil($total / $perPage)),
                'summary' => [
                    'buyers' => $total,
                    'repeat_buyers' => (int) ($summary->repeat_buyers ?? 0),
                    'orders' => (int) ($summary->orders ?? 0),
                    'revenue' => round((float) ($summary->revenue ?? 0), 2),
                    'site_buyers' => (int) ($summary->site_buyers ?? 0),
                    'both_buyers' => (int) ($summary->both_buyers ?? 0),
                ],
            ],
            'shops' => DB::table('shops')->whereIn('id', DB::table('etsy_orders')->distinct()->pluck('shop_id'))->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function show(Customer $customer, Customers $customers): JsonResponse
    {
        return response()->json(['data' => $customers->history($customer)]);
    }
}
