<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\EtsyProductAlias;
use App\Models\Product;
use App\Services\EtsySales\EtsyProductMatcher;
use App\Services\EtsySales\EtsySalesImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * "Порядок": data that needs a human decision.
 * First section: Etsy sale lines that could not be linked to a catalogue product.
 */
class SanitiseController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'sections' => [
                ['key' => 'unlinked-sales', 'count' => $this->unlinkedQuery()->distinct()->count(DB::raw('CONCAT(COALESCE(o.shop_id, 0), "|", i.product_name)'))],
            ],
        ]);
    }

    public function unlinkedSales(EtsyProductMatcher $matcher): JsonResponse
    {
        $groups = $this->unlinkedQuery()
            ->leftJoin('shops as s', 's.id', '=', 'o.shop_id')
            ->groupBy('o.shop_id', 'i.product_name', 's.name', 's.color')
            ->orderByDesc(DB::raw('SUM(i.quantity)'))
            ->get([
                'o.shop_id',
                's.name as shop_name',
                's.color as shop_color',
                'i.product_name',
                DB::raw('COUNT(*) as lines_count'),
                DB::raw('SUM(i.quantity) as quantity'),
                DB::raw('ROUND(SUM(i.line_total), 2) as revenue'),
                DB::raw('MIN(o.order_datetime) as first_sold_at'),
                DB::raw('MAX(o.order_datetime) as last_sold_at'),
                DB::raw('MAX(i.etsy_listing_id) as etsy_listing_id'),
            ]);

        $suggested = [];
        $data = $groups->map(function ($g) use ($matcher, &$suggested) {
            $suggestions = preg_match(EtsyProductMatcher::JUNK, (string) $g->product_name)
                ? []
                : $matcher->suggest((string) $g->product_name, $g->shop_id ? (int) $g->shop_id : null);
            foreach ($suggestions as $s) {
                $suggested[$s['id']] = true;
            }

            return [
                'key' => ($g->shop_id ?? 0).'|'.$g->product_name,
                'shop_id' => $g->shop_id ? (int) $g->shop_id : null,
                'shop_name' => $g->shop_name,
                'shop_color' => $g->shop_color,
                'product_name' => $g->product_name,
                'is_junk' => (bool) preg_match(EtsyProductMatcher::JUNK, (string) $g->product_name),
                'lines_count' => (int) $g->lines_count,
                'quantity' => (int) $g->quantity,
                'revenue' => (float) $g->revenue,
                'first_sold_at' => $g->first_sold_at,
                'last_sold_at' => $g->last_sold_at,
                'etsy_url' => $g->etsy_listing_id ? 'https://www.etsy.com/listing/'.$g->etsy_listing_id : null,
                'suggestions' => $suggestions,
            ];
        });

        return response()->json([
            'data' => $data,
            'products' => $this->productsPayload(),
        ]);
    }

    public function linkSales(Request $request, EtsySalesImporter $importer): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'groups' => ['required', 'array', 'min:1', 'max:500'],
            'groups.*.shop_id' => ['nullable', 'integer'],
            'groups.*.product_name' => ['required', 'string'],
            'remember' => ['boolean'],
        ], [
            'product_id.required' => 'Выберите товар.',
        ]);

        $productId = (int) $data['product_id'];
        $remember = $data['remember'] ?? true;
        $shops = [(int) Product::query()->withoutGlobalScopes()->whereKey($productId)->value('shop_id')];
        $linked = 0;

        DB::transaction(function () use ($data, $productId, $remember, &$linked, &$shops) {
            foreach ($data['groups'] as $group) {
                $shopId = isset($group['shop_id']) ? (int) $group['shop_id'] : null;

                $ids = $this->unlinkedQuery()
                    ->where('i.product_name', $group['product_name'])
                    ->when($shopId, fn ($q) => $q->where('o.shop_id', $shopId), fn ($q) => $q->whereNull('o.shop_id'))
                    ->pluck('i.id');

                $linked += DB::table('etsy_order_items')->whereIn('id', $ids)->update(['product_id' => $productId]);

                if ($remember) {
                    EtsyProductAlias::remember($shopId, $group['product_name'], $productId);
                }
                if ($shopId) {
                    $shops[] = $shopId;
                }
            }
        });

        foreach (array_unique(array_filter($shops)) as $shopId) {
            $importer->refreshSalesCounts($shopId);
        }

        return response()->json([
            'linked' => $linked,
            'message' => 'Привязано строк продаж: '.$linked.'.',
        ]);
    }

    private function unlinkedQuery()
    {
        return DB::table('etsy_order_items as i')
            ->join('etsy_orders as o', 'o.id', '=', 'i.order_id')
            ->whereNull('i.product_id');
    }

    /** Every catalogue product the manager can pick in the popup. */
    private function productsPayload(): array
    {
        return Product::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->with(['media' => fn ($q) => $q->where('role', 'main'), 'shop:id,name,color'])
            ->orderByDesc('sales_count')
            ->orderBy('name')
            ->get(['id', 'shop_id', 'kind', 'name', 'is_published', 'sales_count', 'etsy_listing_id'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'kind' => $p->kind,
                'shop_id' => $p->shop_id,
                'shop_name' => $p->shop?->name,
                'shop_color' => $p->shop?->color,
                'is_published' => (bool) $p->is_published,
                'sales_count' => (int) $p->sales_count,
                'etsy_listing_id' => $p->etsy_listing_id,
                'thumb' => $p->mainImageMedia()?->thumb_url,
            ])
            ->all();
    }
}
