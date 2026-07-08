@extends('layouts.app')

@section('title', 'Shop Patterns — ' . config('shop.name'))
@section('meta_description', 'Easy PDF sewing patterns for beginners — bags, pouches, organizers and bundles.')

@section('content')
    <section class="bss-shop-hero">
        <div class="bss-container" style="padding-top:56px;padding-bottom:56px;">
            <x-breadcrumbs :items="[
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Shop'],
            ]" />

            <h1 class="fr bss-shop-hero__title">Shop Patterns</h1>
            <p class="bss-shop-hero__lead">Beginner-friendly PDF patterns with video tutorials — instant download, sew tonight.</p>
        </div>
    </section>

    <div class="bss-container bss-shop-layout">
        <aside class="bss-shop-sidebar">
            <form method="get" action="{{ route('shop.index') }}" class="bss-shop-filters">
                @if($filters['category'])
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                @endif
                @if($filters['level'])
                    <input type="hidden" name="level" value="{{ $filters['level'] }}">
                @endif
                @if($filters['sort'] && $filters['sort'] !== 'featured')
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                @endif

                <div class="bss-shop-search">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search patterns">
                </div>
            </form>

            <div class="bss-filter-block">
                <div class="bss-filter-block__title">Category</div>
                <div class="bss-filter-list">
                    <a href="{{ route('shop.index', array_filter(['level' => $filters['level'], 'sort' => $filters['sort'], 'q' => $filters['q']])) }}"
                       @class(['bss-filter-list__item', 'is-active' => $filters['category'] === ''])>
                        <span>All</span>
                        <span class="bss-filter-list__count">{{ $totalCount }}</span>
                    </a>
                    @foreach($categories as $category)
                        <a href="{{ route('shop.index', array_filter(['category' => $category->code, 'level' => $filters['level'], 'sort' => $filters['sort'], 'q' => $filters['q']])) }}"
                           @class(['bss-filter-list__item', 'is-active' => $filters['category'] === $category->code])>
                            <span>{{ $category->name }}</span>
                            <span class="bss-filter-list__count">{{ $category->products_count }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="bss-filter-block">
                <div class="bss-filter-block__title">Skill level</div>
                <div class="bss-pill-row">
                    <a href="{{ route('shop.index', array_filter(['category' => $filters['category'], 'sort' => $filters['sort'], 'q' => $filters['q']])) }}"
                       @class(['bss-pill', 'is-active' => $filters['level'] === ''])>All</a>
                    @foreach($skillLevels as $level)
                        <a href="{{ route('shop.index', array_filter(['category' => $filters['category'], 'level' => $level, 'sort' => $filters['sort'], 'q' => $filters['q']])) }}"
                           @class(['bss-pill', 'is-active' => $filters['level'] === $level])>{{ ucfirst($level) }}</a>
                    @endforeach
                </div>
            </div>

            <div class="bss-bundle-promo">
                <div class="bss-bundle-promo__head">
                    <i data-lucide="gift" aria-hidden="true"></i>
                    <span class="fr">Bundles save more</span>
                </div>
                <p>Grab a bundle and get several patterns at a lower price per make.</p>
            </div>
        </aside>

        <div class="bss-shop-main">
            <div class="bss-shop-toolbar">
                <span data-bss-shop-count>{{ $products->total() }} patterns</span>
                <form method="get" action="{{ route('shop.index') }}">
                    @if($filters['category'])
                        <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    @endif
                    @if($filters['level'])
                        <input type="hidden" name="level" value="{{ $filters['level'] }}">
                    @endif
                    @if($filters['q'])
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    <label class="bss-sort">
                        Sort
                        <select name="sort" onchange="this.form.submit()">
                            <option value="featured" @selected($filters['sort'] === 'featured')>Featured</option>
                            <option value="low" @selected($filters['sort'] === 'low')>Price: low to high</option>
                            <option value="high" @selected($filters['sort'] === 'high')>Price: high to low</option>
                            <option value="az" @selected($filters['sort'] === 'az')>Name: A–Z</option>
                        </select>
                    </label>
                </form>
            </div>

            @if($products->isEmpty())
                <p class="bss-empty">No patterns match your filters.</p>
            @else
                <div class="bss-product-grid" data-bss-shop-grid>
                    @include('shop._product-grid-items', ['products' => $products])
                </div>

                @if($products->hasMorePages())
                    <div
                        class="bss-blog-load-more"
                        data-bss-shop-load-more
                        data-url="{{ route('shop.more') }}"
                        data-page="{{ $products->currentPage() + 1 }}"
                    >
                        <button type="button" class="bss-blog-load-more__btn" data-bss-shop-load-more-btn>
                            Load more items
                        </button>
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
