<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = config('shop.per_page', 12);
        $products = $this->filteredProductsQuery($request)->paginate($perPage)->withQueryString();

        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['catalogProducts as products_count' => fn ($q) => $q->shop()])
            ->orderBy('sort_order')
            ->get();

        $skillLevels = Product::query()
            ->shop()
            ->whereNotNull('skill_level')
            ->distinct()
            ->orderBy('skill_level')
            ->pluck('skill_level');

        $totalCount = Product::query()->shop()->count();

        return view('shop.index', [
            'activeNav' => 'shop',
            'categories' => $categories,
            'skillLevels' => $skillLevels,
            'products' => $products,
            'totalCount' => $totalCount,
            'filters' => $this->filtersFromRequest($request),
        ]);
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
            ])
            ->firstOrFail();

        $categoryIds = $product->categories->pluck('id');

        $related = Product::query()
            ->shop()
            ->where('id', '!=', $product->id)
            ->when(
                $categoryIds->isNotEmpty(),
                fn ($q) => $q->whereHas('categories', fn ($cq) => $cq->whereIn('categories.id', $categoryIds)),
                fn ($q) => $q->when($product->category_id, fn ($cq) => $cq->where('category_id', $product->category_id)),
            )
            ->with(['category', 'categories', 'media'])
            ->orderByDesc('is_featured')
            ->limit(4)
            ->get();

        $featuredReviews = Review::query()
            ->where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('shop.show', [
            'activeNav' => 'shop',
            'product' => $product,
            'related' => $related,
            'featuredReviews' => $featuredReviews,
        ]);
    }

  /** @return array{category: string, level: string, sort: string, q: string} */
    private function filtersFromRequest(Request $request): array
    {
        return [
            'category' => $request->string('category')->toString(),
            'level' => $request->string('level')->toString(),
            'sort' => $request->string('sort')->toString() ?: 'featured',
            'q' => trim($request->string('q')->toString()),
        ];
    }

    private function filteredProductsQuery(Request $request): Builder
    {
        $filters = $this->filtersFromRequest($request);

        $query = Product::query()
            ->shop()
            ->with(['category', 'categories', 'media'])
            ->withCount('media');

        if ($filters['category'] !== '') {
            $query->whereHas('categories', fn ($q) => $q->where('code', $filters['category']));
        }

        if ($filters['level'] !== '') {
            $query->where('skill_level', $filters['level']);
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        match ($filters['sort']) {
            'low' => $query->orderBy('price'),
            'high' => $query->orderByDesc('price'),
            'az' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        return $query;
    }
}
