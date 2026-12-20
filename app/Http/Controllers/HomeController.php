<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Home = the catalogue overview: category chips, the bestsellers, then a carousel of
 * the top patterns of every shop section ending with a «See all N» tile.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Up to nine cards (two rows of five with the «See all» tile); narrower screens show fewer.
        $limit = config('shop.home_section_limit', 9);

        $sections = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with('media')
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $category) use ($limit) {
                $base = Product::query()
                    ->shop()
                    ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id));

                $category->setAttribute('products_total', (clone $base)->count());
                $category->setRelation('homeProducts', $base
                    ->with(ShopController::CARD_RELATIONS)
                    ->orderByDesc('is_featured')
                    ->orderByDesc('sales_count')
                    ->orderBy('sort_order')
                    ->limit($limit)
                    ->get());

                return $category;
            })
            ->filter(fn (Category $category) => $category->homeProducts->isNotEmpty())
            ->values();

        $bestsellers = Product::query()
            ->shop()
            ->with(ShopController::CARD_RELATIONS)
            ->orderByDesc('sales_count')
            ->orderByDesc('is_featured')
            ->limit($limit)
            ->get();

        // «Shop by category» tiles: each section's best seller photo (a promo photo when there is one),
        // never the same photo twice.
        $used = [];
        $categoryTiles = $sections->map(function (Category $category) use (&$used) {
            // A photo set for the section in the manager wins.
            $own = $category->media->firstWhere('role', 'main');
            if ($own) {
                return ['category' => $category, 'image' => $own];
            }

            $images = $category->homeProducts->map(fn (Product $product) => $product->mainImageMedia())->filter();
            $image = $images->first(fn ($media) => str_starts_with((string) $media->original_name, 'promo-') && ! in_array($media->id, $used, true))
                ?? $images->first(fn ($media) => ! in_array($media->id, $used, true))
                ?? $images->first();
            if ($image) {
                $used[] = $image->id;
            }

            return ['category' => $category, 'image' => $image];
        });

        // «Shop by collection»: every series with at least two patterns on sale, previewed by its top three.
        $collections = ProductCollection::query()
            ->withCount(['products' => fn ($q) => $q->shop()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn (ProductCollection $collection) => $collection->products_count > 1)
            ->each(fn (ProductCollection $collection) => $collection->setRelation('previewProducts', Product::query()
                ->shop()
                ->where('collection_id', $collection->id)
                ->with('media')
                ->orderByDesc('is_featured')
                ->orderByDesc('sales_count')
                ->orderBy('sort_order')
                ->limit(3)
                ->get()))
            ->values();

        // Only real numbers: buyers of the imported Etsy orders, published reviews.
        $buyers = (int) DB::table('etsy_orders')->distinct()->count('buyer_email');
        $reviews = DB::table('reviews')->where('is_published', true);

        return view('home', [
            'categoryTiles' => $categoryTiles,
            'collections' => $collections,
            'happySewists' => $buyers >= 100 ? (int) (floor($buyers / 100) * 100) : null,
            'rating' => (clone $reviews)->count() >= 5 ? round((float) (clone $reviews)->avg('rating'), 1) : null,
            'activeNav' => 'shop',
            'sections' => $sections,
            'bestsellers' => $bestsellers,
            'totalCount' => Product::query()->shop()->count(),
        ]);
    }
}
