@extends('layouts.app')

@php
    use App\Services\Catalog\CatalogFilters;

    $collection = $collection ?? null;
    $chosen = $catalogFilters->chosen();
    $title = $category?->name
        ?? ($collection ? __(':name collection', ['name' => $collection->name]) : null)
        ?? ($filters['q'] !== '' ? __('Search: :q', ['q' => $filters['q']]) : (count($chosen) === 1 && $chosen[0]['param'] !== 'price' && $chosen[0]['param'] !== 'avoid' ? __(':label patterns', ['label' => __($chosen[0]['label'])]) : __('All patterns')));
    // Sort and words stay when filters change; filters stay when the sort changes.
    $keep = fn (?CatalogFilters $f = null, array $override = []) => array_filter(array_merge(
        ($f ?? $catalogFilters)->params(),
        ['sort' => $filters['sort'] !== 'featured' ? $filters['sort'] : null, 'q' => $filters['q']],
        $override,
    ), fn ($v) => $v !== null && $v !== '');
    $urlFor = fn (CatalogFilters $f) => $baseUrl . (($query = str_replace('%2C', ',', http_build_query($keep($f)))) !== '' ? '?' . $query : '');
    $priceKeep = $keep($catalogFilters->without('price'));
@endphp

@section('title', ($category?->meta_title ?: $title) . ($products->currentPage() > 1 ? ' — ' . __('Page :n', ['n' => $products->currentPage()]) : '') . ' — ' . config('shop.name'))
@section('meta_description', $category?->meta_description ?: ($category?->description ?: __('PDF sewing patterns with video tutorials.')))

@if(! $catalogFilters->isEmpty())
    @push('styles')
        <meta name="robots" content="noindex, follow">
    @endpush
@endif

@section('content')
    <div class="st-wrap">

        <header class="st-pagehead st-pagehead--tight">
            <h1>{{ $title }}@if($products->currentPage() > 1)<span class="st-pagehead__page"> · {{ __('Page :n of :total', ['n' => $products->currentPage(), 'total' => $products->lastPage()]) }}</span>@endif</h1>
            @if($category?->description)
                <p>{{ $category->description }}</p>
            @endif
        </header>

        <div class="st-catalog">
            @include('shop._facets', ['formAction' => $baseUrl, 'formKeep' => $priceKeep])

            <div class="st-catalog__main">
                <form method="get" action="{{ $baseUrl }}" class="st-toolbar st-catalog__toolbar">
                    @foreach($keep(null, ['sort' => null]) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach

                    <span class="st-toolbar__count">{{ $products->total() === 1 ? __(':count pattern', ['count' => $products->total()]) : __(':count patterns', ['count' => $products->total()]) }}@if(! $catalogFilters->isEmpty()) <span class="st-toolbar__of">{{ __('of :total', ['total' => $totalCount]) }}</span>@endif</span>

                    <label class="st-select">
                        <span>{{ __('Sort by') }}</span>
                        <select name="sort" onchange="this.form.submit()">
                            <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('Recommended') }}</option>
                            <option value="popular" @selected($filters['sort'] === 'popular')>{{ __('Bestsellers') }}</option>
                            <option value="new" @selected($filters['sort'] === 'new')>{{ __('Newest') }}</option>
                            <option value="low" @selected($filters['sort'] === 'low')>{{ __('Price: low to high') }}</option>
                            <option value="high" @selected($filters['sort'] === 'high')>{{ __('Price: high to low') }}</option>
                            <option value="az" @selected($filters['sort'] === 'az')>{{ __('Name: A–Z') }}</option>
                        </select>
                    </label>
                    <noscript><button type="submit" class="st-btn st-btn--outline">{{ __('Apply') }}</button></noscript>
                </form>

                @include('shop._chosen', ['clearUrl' => $urlFor(new CatalogFilters())])

        @if($products->isEmpty())
            <div class="st-empty">
                <p>{{ __('No patterns match all of your choices. Remove one of them above, or') }}</p>
                <a href="{{ $baseUrl }}" class="st-btn st-btn--outline">{{ __('Show all patterns') }}</a>
            </div>
        @else
            <div class="st-grid st-grid--4" data-bss-shop-grid>
                @include('shop._product-grid-items', ['products' => $products])
            </div>

            @if($products->currentPage() > 1)
                {{-- An opened page N (from a link or a search engine) shows just its own patterns, with page links. --}}
                @include('shop._pagination', ['paginator' => $products])
            @elseif($products->hasMorePages())
                <div class="st-loadmore" data-bss-shop-load-more
                     data-url="{{ route('shop.more', $keep(null, $category ? ['category' => $category->code] : ['category' => $filters['category'] ?: null, 'collection' => $collection?->code])) }}"
                     data-page="{{ $products->currentPage() + 1 }}">
                    {{-- A real link to the next page: search engines follow it; with JS the next page loads in place, on scroll too. --}}
                    <a href="{{ $products->nextPageUrl() }}" rel="next" class="st-btn st-btn--outline st-btn--wide" data-bss-shop-load-more-btn>{{ __('Show more patterns') }}</a>
                </div>
            @endif
        @endif
            </div>
        </div>
    </div>
@endsection
