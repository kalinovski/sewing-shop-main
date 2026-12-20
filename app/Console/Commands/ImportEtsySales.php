<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pulls Etsy prices and sales counts from the Etsy orders imported from the shop mailboxes
 * (admin → «Статистика» → «Загрузить продажи»).
 *
 * An order item points at a pattern by product_id (set on import), otherwise
 * only by its Etsy title at the time of sale, so titles are matched loosely,
 * within the same shop.
 *
 *   php artisan catalog:import-sales --dry-run
 *   php artisan catalog:import-sales
 *   php artisan catalog:import-sales --overwrite-prices
 */
class ImportEtsySales extends Command
{
    protected $signature = 'catalog:import-sales
        {--dry-run : Show what would change without saving}
        {--overwrite-prices : Replace prices that are already set (default: only fill empty / $0 prices)}
        {--min-similarity=82 : Minimum title similarity (%) for items without a pattern link}';

    protected $description = 'Import Etsy prices and sales counts from the Etsy orders (etsy_orders)';

    /** Lines the e-mail parser mistook for products. */
    private const JUNK = '/^(цена|ндс|сумма|price|tax|vat|subtotal|total)\b/iu';

    public function handle(): int
    {

        $products = Product::query()->withTrashed()->get();
        $byId = $products->keyBy('id');

        $items = DB::table('etsy_order_items as i')
            ->join('etsy_orders as o', 'o.id', '=', 'i.order_id')
            ->select('i.product_name', 'i.product_id', 'i.quantity', 'i.unit_price', 'o.shop_id', 'o.order_datetime', 'o.currency')
            ->orderBy('o.order_datetime')
            ->get();

        /** @var array<int, array{qty:int, price:?float, at:?string, currency:?string}> $stats */
        $stats = [];
        $unmatched = [];
        $titleCache = [];
        $skipped = 0;

        foreach ($items as $item) {
            $name = trim((string) $item->product_name);

            if ($name === '' || preg_match(self::JUNK, $name)) {
                $skipped++;
                continue;
            }

            $product = $item->product_id ? $byId->get($item->product_id) : null;

            if (! $product) {
                $shopId = $item->shop_id;
                $key = $shopId.'|'.$name;
                $product = $titleCache[$key] ??= $this->matchByTitle($name, $products->where('shop_id', $shopId));
            }

            if (! $product) {
                $unmatched[$name] = ($unmatched[$name] ?? 0) + (int) $item->quantity;
                continue;
            }

            $row = $stats[$product->id] ?? ['qty' => 0, 'price' => null, 'at' => null, 'currency' => null];
            $row['qty'] += (int) $item->quantity;

            // Orders are sorted by date, so the last price seen is the current listing price.
            if ((float) $item->unit_price > 0) {
                $row['price'] = (float) $item->unit_price;
                $row['at'] = $item->order_datetime;
                $row['currency'] = $item->currency;
            }

            $stats[$product->id] = $row;
        }

        $this->report($products, $stats, $unmatched, $skipped);

        if ($this->option('dry-run')) {
            $this->warn('Dry run — nothing saved.');

            return self::SUCCESS;
        }

        $this->save($products, $stats);

        return self::SUCCESS;
    }

    private function matchByTitle(string $title, Collection $candidates): ?Product
    {
        $needle = $this->normalize($title);
        $best = null;
        $bestScore = 0.0;

        foreach ($candidates as $product) {
            $hay = $this->normalize($product->name);

            if ($hay === $needle || str_starts_with($hay, $needle) || str_starts_with($needle, $hay)) {
                return $product;
            }

            similar_text($needle, $hay, $percent);

            if ($percent > $bestScore) {
                $bestScore = $percent;
                $best = $product;
            }
        }

        return $bestScore >= (float) $this->option('min-similarity') ? $best : null;
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/\b(pdf|pattern|patterns|sewing|tutorial|digital|download|instant|diy|the|and|with|for)\b/u', ' ', $text);

        return trim(preg_replace('/[^a-z0-9а-я]+/u', ' ', $text));
    }

    private function report(Collection $products, array $stats, array $unmatched, int $skipped): void
    {
        $overwrite = (bool) $this->option('overwrite-prices');

        $rows = collect($stats)
            ->map(function (array $s, int $id) use ($products, $overwrite) {
                $p = $products->firstWhere('id', $id);
                $newPrice = $s['price'] !== null && ($overwrite || (float) $p->price <= 0)
                    ? number_format($s['price'], 2)
                    : '(keep)';

                return [$p->displayName(), $s['qty'], number_format((float) $p->price, 2), $newPrice];
            })
            ->sortByDesc(fn ($r) => $r[1])
            ->values()
            ->all();

        $this->table(['Pattern', 'Sold', 'Price now', 'New price'], $rows);
        $this->info(count($stats).' patterns matched, '.collect($stats)->sum('qty').' units sold. '.$skipped.' junk lines skipped.');

        if ($unmatched !== []) {
            arsort($unmatched);
            $this->warn(count($unmatched).' Etsy titles not found in the catalogue (not on the site yet, or renamed):');
            foreach (array_slice($unmatched, 0, 25, true) as $name => $qty) {
                $this->line("  {$qty} × ".mb_strimwidth($name, 0, 100, '…'));
            }
        }
    }

    private function save(Collection $products, array $stats): void
    {
        $overwrite = (bool) $this->option('overwrite-prices');
        $now = now();

        DB::transaction(function () use ($products, $stats, $overwrite, $now) {
            foreach ($products as $product) {
                $s = $stats[$product->id] ?? null;

                $product->sales_count = $s['qty'] ?? 0;
                $product->sales_synced_at = $now;

                if ($s && $s['price'] !== null && ($overwrite || (float) $product->price <= 0)) {
                    $product->price = $s['price'];
                    $product->currency = $s['currency'] ?: $product->currency;
                }

                $product->saveQuietly();
            }
        });

        $this->info('Saved.');
    }
}
