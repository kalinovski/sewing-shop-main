<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\Search\SearchQuery;
use App\Services\Search\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(private readonly SiteSearch $search) {}

    public function index(Request $request): View
    {
        $query = SearchQuery::fromRequest($request);
        $result = $this->search->products($query);
        $products = $this->page($result['products'], max(1, $request->integer('page', 1)), $request);

        // Filter panel counted on everything the words find, so each number is what a click gives.
        $pool = $query->filters->isEmpty() ? $result['products'] : $this->search->withoutFilters($query);

        return view('search.index', [
            'activeNav' => null,
            'query' => $query,
            'products' => $products,
            'partial' => $result['partial'],
            'didYouMean' => $result['products']->isEmpty() || $result['partial']
                ? $this->search->didYouMean($query->text, $result['missing'])
                : null,
            'missing' => $result['missing'],
            'panel' => $query->filters->panel($pool),
            'sections' => Category::query()->where('is_active', true)->whereHas('catalogProducts', fn ($q) => $q->shop())->orderBy('sort_order')->get(),
            'articles' => $this->search->articles($query),
            'bestsellers' => $result['products']->isEmpty()
                ? Product::query()->shop()->with(ShopController::CARD_RELATIONS)->orderByDesc('sales_count')->limit(4)->get()
                : collect(),
        ]);
    }

    public function more(Request $request): JsonResponse
    {
        $query = SearchQuery::fromRequest($request);
        $products = $this->page($this->search->products($query)['products'], max(1, $request->integer('page', 2)), $request);

        return response()->json([
            'html' => view('shop._product-grid-items', ['products' => $products])->render(),
            'has_more' => $products->hasMorePages(),
            'loaded' => min($products->currentPage() * $products->perPage(), $products->total()),
            'total' => $products->total(),
            'next_page' => $products->hasMorePages() ? $products->currentPage() + 1 : null,
        ]);
    }

    public function suggest(Request $request): JsonResponse
    {
        $text = mb_substr(trim($request->string('q')->toString()), 0, 80);

        if (mb_strlen($text) < 2) {
            return response()->json(['tags' => [], 'sections' => [], 'products' => []]);
        }

        return response()->json($this->search->suggest($text));
    }

    private function page(Collection $all, int $page, Request $request): LengthAwarePaginator
    {
        $perPage = config('shop.per_page', 12);

        return new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }
}
