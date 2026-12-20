<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use App\Models\Media;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

/**
 * "Обзор": the best sellers of each shop: all time, the last year, 3 months and month.
 * Counts Etsy sales (orders imported from the sale e-mails): the site's own orders so far are test ones.
 */
class DashboardController extends Controller
{
    private const PERIODS = [
        'all' => ['label' => 'За всё время'],
        'year' => ['label' => '365 дней', 'days' => 365],
        'quarter' => ['label' => '3 месяца', 'months' => 3],
        'month' => ['label' => 'Месяц', 'months' => 1],
    ];

    private const TOP = 5;

    public function topSellers(): JsonResponse
    {
        return response()->json(['data' => $this->report()]);
    }

    /** The same report as a PDF: one A4 landscape page per shop, places down, periods across, with covers. */
    public function topSellersPdf(): Response
    {
        $report = $this->report(withImages: true);
        $now = CarbonImmutable::now((string) (config('services.etsy.stats_timezone') ?: 'UTC'));

        $html = view('manager.top-sellers-pdf', [
            'shops' => $report,
            'top' => self::TOP,
            'generatedAt' => $now,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        $name = 'top-sellers-'.$now->format('Y-m-d').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function report(bool $withImages = false): array
    {
        $now = CarbonImmutable::now();
        $shopIds = DB::table('etsy_orders')->distinct()->orderBy('shop_id')->pluck('shop_id')->filter()->all();
        $shops = Shop::query()->whereIn('id', $shopIds)->orderBy('id')->get(['id', 'name']);
        $result = [];
        $productIds = [];

        foreach ($shops as $shop) {
            $periods = [];
            foreach (self::PERIODS as $key => $period) {
                $from = match (true) {
                    isset($period['days']) => $now->subDays($period['days']),
                    isset($period['months']) => $now->subMonthsNoOverflow($period['months']),
                    default => null,
                };
                $rows = $this->ranking((int) $shop->id, $from, $now);
                $productIds = array_merge($productIds, $rows->pluck('product_id')->all());
                $periods[] = [
                    'key' => $key,
                    'label' => $period['label'],
                    'from' => $from?->toDateString() ?? $this->firstSaleDate((int) $shop->id),
                    'rows' => $rows,
                ];
            }
            $result[] = ['shop_id' => (int) $shop->id, 'shop' => $shop->name, 'periods' => $periods];
        }

        $products = Product::query()->withoutGlobalScopes()->with(['media' => fn ($q) => $q->where('role', 'main')])
            ->whereIn('id', array_unique($productIds))
            ->get(['id', 'name', 'code', 'shop_id', 'is_published', 'deleted_at'])
            ->keyBy('id');

        foreach ($result as &$shopBlock) {
            foreach ($shopBlock['periods'] as &$period) {
            $period['rows'] = $period['rows']->map(function ($row) use ($products, $withImages) {
                $product = $products->get($row->product_id);
                $image = $product?->mainImageMedia();

                return [
                    'product_id' => (int) $row->product_id,
                    'name' => $product?->name ?? 'Товар #'.$row->product_id,
                    'image' => $image?->thumb_url,
                    'image_data' => $withImages && $image ? $this->inlineThumb($image) : null,
                    'units' => (int) $row->units,
                    'orders' => (int) $row->orders,
                    'revenue' => round((float) $row->revenue, 2),
                    'edit_url' => $product && ! $product->deleted_at ? '/catalog/'.$product->id.'/edit' : null,
                ];
            })->values();
            }
            unset($period);
        }
        unset($shopBlock);

        return $result;
    }

    /** A small JPEG as a data URI: dompdf then needs neither network nor WebP. */
    private function inlineThumb(Media $media): ?string
    {
        static $cache = [];
        if (array_key_exists($media->id, $cache)) {
            return $cache[$media->id];
        }

        $variants = $media->metadata['variants'] ?? [];
        $disk = Storage::disk($media->disk ?: 'public');
        $path = null;
        foreach (['thumb', 'card', 'display'] as $variant) {
            if (! empty($variants[$variant]) && $disk->exists($variants[$variant])) {
                $path = $disk->path($variants[$variant]);
                break;
            }
        }
        $path ??= $disk->exists($media->path) ? $disk->path($media->path) : null;

        $data = null;
        $source = $path ? @imagecreatefromstring((string) file_get_contents($path)) : false;
        if ($source) {
            $side = 160;
            $w = imagesx($source);
            $h = imagesy($source);
            $crop = min($w, $h);
            $thumb = imagecreatetruecolor($side, $side);
            imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
            imagecopyresampled($thumb, $source, 0, 0, (int) (($w - $crop) / 2), (int) (($h - $crop) / 2), $side, $side, $crop, $crop);
            ob_start();
            imagejpeg($thumb, null, 82);
            $data = 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
        }

        return $cache[$media->id] = $data;
    }

    /** One product's Etsy sales month by month, from its first sale (or the shop's first order) to this month, empty months included. */
    public function productSales(int $product): JsonResponse
    {
        $product = Product::query()->withoutGlobalScopes()->findOrFail($product);
        $tz = (string) (config('services.etsy.stats_timezone') ?: config('app.timezone') ?: 'UTC');
        $appTz = (string) config('app.timezone', 'UTC');

        $lines = DB::table('etsy_order_items as i')
            ->join('etsy_orders as o', 'o.id', '=', 'i.order_id')
            ->where('i.product_id', $product->id)
            ->selectRaw('COALESCE(o.order_datetime, o.email_datetime) AS sold_at, i.quantity, i.order_id,
                o.etsy_order_id, o.shop_id, o.ship_country, o.discount_code, o.buyer_email, o.buyer_username,
                COALESCE(i.line_total, 0) AS list_total,
                COALESCE(i.line_total, 0) * CASE WHEN o.original_total > 0
                    THEN GREATEST(0, (o.order_total - COALESCE(o.tax_amount, 0)) / o.original_total) ELSE 1 END AS paid')
            ->get();

        $months = [];
        foreach ($lines as $line) {
            if (! $line->sold_at) {
                continue;
            }
            $key = CarbonImmutable::parse($line->sold_at, $appTz)->setTimezone($tz)->format('Y-m');
            $months[$key] ??= ['units' => 0, 'revenue' => 0.0, 'orders' => []];
            $months[$key]['units'] += (int) $line->quantity;
            $months[$key]['revenue'] += (float) $line->paid;
            $months[$key]['orders'][$line->order_id] = true;
        }

        $start = $months !== [] ? min(array_keys($months)) : null;
        $shopFirst = $this->firstSaleDate((int) $product->shop_id);
        $start ??= $shopFirst ? substr($shopFirst, 0, 7) : null;

        $series = [];
        if ($start) {
            $cursor = CarbonImmutable::createFromFormat('Y-m-d', $start.'-01', $tz)->startOfMonth();
            $end = CarbonImmutable::now($tz)->startOfMonth();
            while ($cursor->lte($end)) {
                $key = $cursor->format('Y-m');
                $series[] = [
                    'month' => $key,
                    'units' => $months[$key]['units'] ?? 0,
                    'orders' => isset($months[$key]) ? count($months[$key]['orders']) : 0,
                    'revenue' => round($months[$key]['revenue'] ?? 0, 2),
                ];
                $cursor = $cursor->addMonthNoOverflow();
            }
        }

        // Every sale of this pattern, newest first. Buyers are not shown, only whether they bought before.
        $buyerKey = fn ($o) => strtolower((string) ($o->buyer_email ?: $o->buyer_username ?: ''));
        $buyers = $lines->map($buyerKey)->filter()->unique()->values();
        $firstOrder = $buyers->isEmpty() ? collect() : DB::table('etsy_orders')
            ->where(fn ($q) => $q->whereIn(DB::raw('LOWER(buyer_email)'), $buyers)->orWhereIn(DB::raw('LOWER(buyer_username)'), $buyers))
            ->selectRaw('LOWER(COALESCE(NULLIF(buyer_email, ""), buyer_username)) AS buyer, COUNT(*) AS n, MIN(COALESCE(order_datetime, email_datetime)) AS first_at')
            ->groupBy('buyer')->get()->keyBy('buyer');
        $shopNames = DB::table('shops')->pluck('name', 'id');

        $sales = $lines->filter(fn ($l) => $l->sold_at)->sortByDesc('sold_at')->values()->map(function ($l) use ($appTz, $tz, $buyerKey, $firstOrder, $shopNames) {
            $buyer = $firstOrder[$buyerKey($l)] ?? null;

            return [
                'sold_at' => CarbonImmutable::parse($l->sold_at, $appTz)->setTimezone($tz)->format('Y-m-d H:i'),
                'order_id' => (int) $l->order_id,
                'etsy_order_id' => $l->etsy_order_id,
                'shop' => $shopNames[$l->shop_id] ?? null,
                'quantity' => (int) $l->quantity,
                'list' => round((float) $l->list_total, 2),
                'paid' => round((float) $l->paid, 2),
                'coupon' => $l->discount_code ?: null,
                'country' => $l->ship_country ?: null,
                // Same buyer: earlier orders (of anything) and how many orders in all.
                'returning' => $buyer && $buyer->first_at < $l->sold_at,
                'buyer_orders' => $buyer ? (int) $buyer->n : null,
            ];
        });

        return response()->json(['data' => [
            'product_id' => $product->id,
            'name' => $product->name,
            'sales' => $sales,
            'months' => $series,
            'total_units' => array_sum(array_column($series, 'units')),
            'total_revenue' => round(array_sum(array_column($series, 'revenue')), 2),
        ]]);
    }

    /** Everything one buyer ordered (Etsy and the site), opened from a sale in the product's sales list. */
    public function buyerOrders(int $order, \App\Services\Customers $customers): JsonResponse
    {
        $customerId = DB::table('etsy_orders')->where('id', $order)->value('customer_id');
        abort_unless($customerId, 404, 'Покупатель этого заказа не найден.');

        return response()->json(['data' => $customers->history(\App\Models\Customer::query()->findOrFail($customerId))]);
    }

    private function firstSaleDate(int $shopId): ?string
    {
        $first = DB::table('etsy_orders')->where('shop_id', $shopId)->min(DB::raw('COALESCE(order_datetime, email_datetime)'));

        return $first ? CarbonImmutable::parse($first)->toDateString() : null;
    }

    /** Units per product in [from, now]; revenue is what buyers paid for the line, the order discount and tax taken out. */
    private function ranking(int $shopId, ?CarbonImmutable $from, CarbonImmutable $to)
    {
        $appTz = (string) config('app.timezone', 'UTC');
        $from = $from?->setTimezone($appTz);
        $to = $to->setTimezone($appTz);

        return DB::table('etsy_order_items as i')
            ->join('etsy_orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.shop_id', $shopId)
            ->whereNotNull('i.product_id')
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(o.order_datetime, o.email_datetime) >= ?', [$from]))
            ->whereRaw('COALESCE(o.order_datetime, o.email_datetime) <= ?', [$to])
            ->groupBy('i.product_id')
            ->selectRaw('i.product_id, SUM(i.quantity) AS units, COUNT(DISTINCT i.order_id) AS orders,
                SUM(COALESCE(i.line_total, 0) * CASE WHEN o.original_total > 0
                    THEN GREATEST(0, (o.order_total - COALESCE(o.tax_amount, 0)) / o.original_total) ELSE 1 END) AS revenue')
            ->orderByDesc('units')
            ->orderByDesc('revenue')
            ->limit(self::TOP)
            ->get();
    }
}
