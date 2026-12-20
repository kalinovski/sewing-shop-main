<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewAggregate;
use App\Services\Catalog\CatalogFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ShopController extends Controller
{
    /** Relations every product card needs. */
    public const CARD_RELATIONS = ['categories', 'media', 'tags', 'externalLinks'];

    public function index(Request $request): View
    {
        return $this->listing($request, null);
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->listing($request, $category);
    }

    /** A collection page: every pattern of the series, with the usual filters. */
    public function collection(Request $request, ProductCollection $collection): View
    {
        return $this->listing($request, null, $collection);
    }

    public function loadMore(Request $request): JsonResponse
    {
        $perPage = config('shop.per_page', 12);
        $page = max(1, (int) $request->integer('page', 2));

        $products = $this->filteredProductsQuery($request)
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'html' => view('shop._product-grid-items', ['products' => $products])->render(),
            'has_more' => $products->hasMorePages(),
            'loaded' => min($products->currentPage() * $products->perPage(), $products->total()),
            'total' => $products->total(),
            'next_page' => $products->hasMorePages() ? $products->currentPage() + 1 : null,
        ]);
    }

    /**
     * Product cards by id, in the order given — for "Recently viewed" and the wishlist,
     * which are kept in the visitor's browser.
     */
    public function cards(Request $request): Response
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(24)
            ->values();

        $products = $ids->isEmpty()
            ? collect()
            : Product::query()->shop()->whereIn('id', $ids)->with(self::CARD_RELATIONS)->get()
                ->sortBy(fn (Product $p) => $ids->search($p->id))
                ->values();

        return response()->view('shop._cards', ['products' => $products]);
    }

    public function wishlist(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('account.saved');
        }

        return view('shop.wishlist', ['activeNav' => null]);
    }

    public function show(string $code): View
    {
        $product = Product::query()
            ->shop()
            ->where('code', $code)
            ->with([
                'category',
                'categories',
                'media',
                'files',
                'details',
                'listItems',
                'externalLinks',
                'tags',
                'keywords',
            ])
            ->firstOrFail();

        // Set by hand in the manager ("Related products").
        $related = $product->relatedProducts()
            ->shop()
            ->with(self::CARD_RELATIONS)
            ->get();

        // The rest of the product's collection (series), shown as its own row.
        $collection = $product->collection_id ? ProductCollection::query()->find($product->collection_id) : null;
        $collectionProducts = $collection
            ? Product::query()
                ->shop()
                ->where('collection_id', $collection->id)
                ->whereKeyNot($product->id)
                ->with(self::CARD_RELATIONS)
                ->orderByDesc('is_featured')
                ->orderByDesc('sales_count')
                ->orderBy('sort_order')
                ->get()
            : collect();

        $alsoLike = $this->alsoLike($product, $related->pluck('id')
            ->merge($collectionProducts->pluck('id'))
            ->push($product->id));

        $featuredReviews = Review::query()
            ->where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('shop.show', [
            'activeNav' => 'shop',
            'product' => $product,
            'activeSection' => $product->primaryCategory()?->code,
            'related' => $related,
            'collection' => $collection,
            'collectionProducts' => $collectionProducts,
            'alsoLike' => $alsoLike,
            'featuredReviews' => $featuredReviews,
            'reviewAggregate' => ReviewAggregate::query()->where('source', 'etsy')->first(),
        ]);
    }

    /** Products sharing the most sections and tags with this one. */
    private function alsoLike(Product $product, Collection $excludeIds): Collection
    {
        $categoryIds = $product->categories->pluck('id');
        $tagIds = $product->tags->pluck('id');

        $candidates = Product::query()
            ->shop()
            ->whereNotIn('id', $excludeIds)
            ->where(function ($q) use ($categoryIds, $tagIds) {
                $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds))
                    ->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $tagIds));
            })
            ->with(self::CARD_RELATIONS)
            ->get();

        return $candidates
            ->sortByDesc(fn (Product $p) => $p->categories->pluck('id')->intersect($categoryIds)->count() * 2
                + $p->tags->pluck('id')->intersect($tagIds)->count()
                + ($p->is_featured ? 1 : 0)
                + min(2, $p->sales_count / 50))
            ->take(8)
            ->values();
    }

    private function listing(Request $request, ?Category $category, ?ProductCollection $collection = null): View
    {
        $perPage = config('shop.per_page', 12);
        $products = $this->filteredProductsQuery($request, $category, $collection)->paginate($perPage)->withQueryString();

        $scope = fn ($q) => $q
            ->when($category, fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $category->id)))
            ->when($collection, fn ($q) => $q->where('collection_id', $collection->id));
        $baseQuery = fn () => $scope(Product::query()->shop());

        $catalogFilters = CatalogFilters::fromRequest($request);
        $inScope = $baseQuery()->with('tags')->get();

        return view('shop.index', [
            'activeNav' => 'shop',
            'category' => $category,
            'collection' => $collection,
            'catalogFilters' => $catalogFilters,
            'panel' => $catalogFilters->panel($inScope),
            'products' => $products,
            'totalCount' => $baseQuery()->count(),
            'filters' => $this->filtersFromRequest($request),
            'baseUrl' => match (true) {
                $category !== null => route('shop.category', $category),
                $collection !== null => route('shop.collection', $collection),
                default => route('shop.index'),
            },
        ]);
    }

    /** Section, sort and words; the shopper filters are CatalogFilters. @return array{category: string, sort: string, q: string} */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'category' => $request->string('category')->toString(),
            'sort' => $request->string('sort')->toString() ?: 'featured',
            'q' => trim($request->string('q')->toString()),
        ];
    }

    private function filteredProductsQuery(Request $request, ?Category $category = null, ?ProductCollection $collection = null): Builder
    {
        $filters = $this->filtersFromRequest($request);

        $query = Product::query()
            ->shop()
            ->with(self::CARD_RELATIONS);

        $categoryCode = $category?->code ?? $filters['category'];

        if ($categoryCode !== '') {
            $query->whereHas('categories', fn ($q) => $q->where('code', $categoryCode));
        }

        // «Show more» on a collection page passes ?collection=code.
        $collectionCode = $collection?->code ?? $request->string('collection')->toString();
        if ($collectionCode !== '') {
            $query->whereHas('productCollection', fn ($q) => $q->where('code', $collectionCode));
        }

        CatalogFilters::fromRequest($request)->apply($query);

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', "%{$search}%"));
            });
        }

        match ($filters['sort']) {
            'popular' => $query->orderByDesc('sales_count')->orderBy('sort_order'),
            'new' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'low' => $query->orderBy('price'),
            'high' => $query->orderByDesc('price'),
            'az' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sales_count')->orderBy('sort_order'),
        };

        return $query;
    }
}
