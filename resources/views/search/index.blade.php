@extends('layouts.app')

@php
    use App\Services\Search\SiteSearch;

    use App\Services\Catalog\CatalogFilters;

    $url = fn (array $override = []) => route('search', $query->params($override));
    $urlFor = fn (CatalogFilters $f) => str_replace('%2C', ',', route('search', $query->params([], $f)));
    $catalogFilters = $query->filters;
    $chosen = $catalogFilters->chosen();
    $sectionName = $query->section !== '' ? $sections->firstWhere('code', $query->section)?->name : null;
    $sort = $query->effectiveSort();

    if ($query->hasText()) {
        $title = __('Results for “:text”', ['text' => $query->text]);
    } elseif ($chosen !== []) {
        $title = __(':labels — patterns', ['labels' => collect($chosen)->pluck('label')->map(fn ($l) => __($l))->implode(', ')]);
    } else {
        $title = __('Search patterns');
    }

    $hasFilters = $chosen !== [] || $sectionName;
    $total = $products->total();

    // Words to highlight in article snippets.
    $highlight = function (string $text) use ($query) {
        $text = e($text);
        if (! $query->hasText()) return $text;
        $stems = collect(app(SiteSearch::class)->terms($query->text))->flatMap(fn ($t) => array_keys($t['stems']))
            ->filter()->sortByDesc(fn ($s) => mb_strlen($s))->map(fn ($s) => preg_quote(e($s), '/'));
        if ($stems->isEmpty()) return $text;

        return preg_replace('/(?<![\p{L}\p{N}])(' . $stems->implode('|') . ')[\p{L}\p{N}]*/iu', '<mark>$0</mark>', $text);
    };
    $snippet = function ($post) use ($query) {
        $source = $post->excerpt ?: SiteSearch::plain((string) $post->body);
        if ($query->hasText()) {
            $plain = SiteSearch::plain((string) $post->body);
            foreach (app(SiteSearch::class)->terms($query->text) as $term) {
                foreach (array_keys($term['stems']) as $stem) {
                    if (! SiteSearch::hasWord((string) $post->excerpt, $stem) && ($pos = mb_stripos($plain, $stem)) !== false) {
                        $start = max(0, $pos - 70);
                        return ($start > 0 ? '… ' : '') . mb_substr($plain, $start, 200) . ' …';
                    }
                }
            }
        }
        return Str::limit($source, 200);
    };
@endphp

@section('title', $title . ' — ' . config('shop.name'))
@section('meta_description', __('Search PDF sewing patterns and tutorials by name, tag or section.'))

@push('styles')
    <meta name="robots" content="noindex, follow">
@endpush

@section('content')
    @php
        $hitStems = $query->hasText()
            ? collect(app(SiteSearch::class)->terms($query->text))->flatMap(fn ($t) => array_keys($t['stems']))->filter()->values()
            : collect();
    @endphp
    <div class="st-wrap st-searchpage" data-st-highlight='@json($hitStems)'>
        <header class="st-searchhead">
            <h1 class="st-searchhead__title">{{ __('Search') }}</h1>

            <form class="st-searchbar" action="{{ route('search') }}" method="get" role="search">
                <label for="search-q" class="st-searchbar__label">{{ __('What are you looking for?') }}</label>
                <div class="st-searchbar__row">
                    <div class="st-searchbar__field">
                        <i class="ph ph-magnifying-glass" data-icon aria-hidden="true"></i>
                        <input id="search-q" type="search" name="q" value="{{ $query->text }}" autocomplete="off" enterkeyhint="search"
                               placeholder="{{ __('Type a word: phone bag, pencil case, Christmas…') }}" data-st-suggest data-st-page-search
                               aria-describedby="search-hint">
                        <button type="button" class="st-searchbar__clear" data-st-clear="search-q" aria-label="{{ __('Clear the search words') }}" hidden>
                            <i class="ph ph-x" data-icon aria-hidden="true"></i>
                        </button>
                    </div>
                    <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Search') }}</button>
                </div>
                <p class="st-searchbar__hint" id="search-hint">{!! __('Change the words and press :enter or “Search”. Your filters below stay as they are.', ['enter' => '<kbd>'.e(__('Enter')).'</kbd>']) !!}</p>
                @foreach($query->params(['q' => null]) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
            </form>

            @if(! $query->isEmpty())
                <p class="st-searchsummary" role="status">
                    @php
                        $foundPatterns = '<strong>'.e($total === 1 ? __(':count pattern', ['count' => $total]) : __(':count patterns', ['count' => $total])).'</strong>';
                        $foundArticles = $articles->isNotEmpty()
                            ? '<strong>'.e($articles->count() === 1 ? __(':count article', ['count' => $articles->count()]) : __(':count articles', ['count' => $articles->count()])).'</strong>'
                            : null;
                        $foundWhat = $foundArticles ? __(':patterns and :articles', ['patterns' => $foundPatterns, 'articles' => $foundArticles]) : $foundPatterns;
                        $foundTags = collect($chosen)->map(fn ($item) => '<span class="st-qword st-qword--tag">'.e(__($item['label'])).'</span>')->implode(' + ');
                        $foundQuery = $query->hasText() ? '<span class="st-qword">'.e($query->text).'</span>' : null;
                    @endphp
                    @if($foundQuery && $foundTags !== '')
                        {!! __('Found :what for :query with :tags', ['what' => $foundWhat, 'query' => $foundQuery, 'tags' => $foundTags]) !!}
                    @elseif($foundQuery)
                        {!! __('Found :what for :query', ['what' => $foundWhat, 'query' => $foundQuery]) !!}
                    @elseif($foundTags !== '')
                        {!! __('Found :what matching :tags', ['what' => $foundWhat, 'tags' => $foundTags]) !!}
                    @else
                        {!! __('Found :what', ['what' => $foundWhat]) !!}
                    @endif
                    @if($query->hasText())
                        <label for="search-q" class="st-searchsummary__edit">{{ __('Change words') }}</label>
                    @endif
                </p>
            @endif
        </header>

        @if($didYouMean)
            <p class="st-notice st-notice--warn" role="status">
                {!! __('Did you mean :link?', ['link' => '<a href="'.e($url(['q' => $didYouMean])).'"><strong>'.e($didYouMean).'</strong></a>']) !!}
            </p>
        @endif
        @if($partial)
            <p class="st-notice" role="status">
                {{ __('No pattern has all of your words, so here are patterns with some of them.') }}
                @if($missing)
                    {!! __('Nothing was found for: :words.', ['words' => '<strong>'.e(implode(', ', $missing)).'</strong>']) !!}
                @endif
            </p>
        @endif

        <div class="st-catalog">
            @include('shop._facets', ['formAction' => route('search'), 'formKeep' => $query->params([], $catalogFilters->without('price'))])

            <div class="st-catalog__main">
        <form method="get" action="{{ route('search') }}" class="st-toolbar st-catalog__toolbar">
            @foreach($query->params(['section' => null, 'sort' => null]) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <span class="st-toolbar__count" data-bss-shop-count>{{ $total === 1 ? __(':count pattern', ['count' => $total]) : __(':count patterns', ['count' => $total]) }}</span>

            <label @class(['st-select', 'is-set' => $query->section !== ''])>
                <span>{{ __('Section') }}</span>
                <select name="section" onchange="this.form.submit()">
                    <option value="">{{ __('All sections') }}</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->code }}" @selected($query->section === $section->code)>{{ $section->name }}</option>
                    @endforeach
                </select>
            </label>

            <label @class(['st-select', 'is-set' => $query->sort !== '' && $query->sort !== ($query->hasText() ? 'best' : 'featured')])>
                <span>{{ __('Sort by') }}</span>
                <select name="sort" onchange="this.form.submit()">
                    @if($query->hasText())
                        <option value="best" @selected($sort === 'best')>{{ __('Best match') }}</option>
                    @endif
                    <option value="featured" @selected($sort === 'featured')>{{ __('Recommended') }}</option>
                    <option value="popular" @selected($sort === 'popular')>{{ __('Bestsellers') }}</option>
                    <option value="new" @selected($sort === 'new')>{{ __('Newest') }}</option>
                    <option value="low" @selected($sort === 'low')>{{ __('Price: low to high') }}</option>
                    <option value="high" @selected($sort === 'high')>{{ __('Price: high to low') }}</option>
                    <option value="az" @selected($sort === 'az')>{{ __('Name: A–Z') }}</option>
                </select>
            </label>
            <noscript><button type="submit" class="st-btn st-btn--outline">{{ __('Apply') }}</button></noscript>
        </form>

        @include('shop._chosen', ['clearUrl' => route('search', $query->hasText() ? ['q' => $query->text] : [])])
        @if($sectionName)
            <p class="st-activefilters"><a class="st-pill" href="{{ $url(['section' => null]) }}">{{ __('Section: :name', ['name' => $sectionName]) }} <i class="ph ph-x" data-icon aria-hidden="true"></i><span class="st-visually-hidden">{{ __('(remove)') }}</span></a></p>
        @endif

        @if($products->isEmpty())
            <div class="st-empty st-searchempty">
                <p><strong>{{ __('No patterns found.') }}</strong></p>
                <ul>
                    @if($query->hasText())<li>{{ __('Check the spelling, or try a shorter word — “bag” instead of “bags with handles”.') }}</li>@endif
                    @if($hasFilters)<li>{{ __('Remove some of your choices above.') }}</li>@endif
                    <li>{!! __('Or look through :link.', ['link' => '<a href="'.e(route('shop.index')).'">'.e(__('all patterns')).'</a>']) !!}</li>
                </ul>
            </div>

            @if($bestsellers->isNotEmpty())
                <h2 class="st-searchpage__sub">{{ __('Our bestsellers') }}</h2>
                <div class="st-grid st-grid--4">
                    @include('shop._product-grid-items', ['products' => $bestsellers])
                </div>
            @endif
        @else
            <div class="st-grid st-grid--4" data-bss-shop-grid>
                @include('shop._product-grid-items', ['products' => $products])
            </div>

            @if($products->currentPage() > 1)
                @include('shop._pagination', ['paginator' => $products])
            @elseif($products->hasMorePages())
                <div class="st-loadmore" data-bss-shop-load-more
                     data-url="{{ route('search.more', $query->params()) }}"
                     data-page="{{ $products->currentPage() + 1 }}">
                    {{-- A real link to the next page: search engines follow it; with JS the next page loads in place, on scroll too. --}}
                    <a href="{{ $products->nextPageUrl() }}" rel="next" class="st-btn st-btn--outline st-btn--wide" data-bss-shop-load-more-btn>{{ __('Show more patterns') }}</a>
                </div>
            @endif
        @endif

            </div>
        </div>

        @if($articles->isNotEmpty())
            <section class="st-searcharticles" aria-labelledby="search-articles-title">
                <h2 id="search-articles-title" class="st-searchpage__sub">{{ __('Articles & tutorials') }}</h2>
                <ul class="st-artlist">
                    @foreach($articles as $post)
                        @php $image = $post->media->firstWhere('role', 'main'); @endphp
                        <li class="st-artlist__item">
                            <a href="{{ route('blog.show', $post) }}" class="st-artlist__img" tabindex="-1" aria-hidden="true">
                                @if($image)<img src="{{ $image->url }}" alt="" loading="lazy" onerror="this.remove()">@endif
                            </a>
                            <div>
                                @if($post->category)<p class="st-artlist__cat">{{ $post->category->name }}</p>@endif
                                <h3 class="st-artlist__title"><a href="{{ route('blog.show', $post) }}">{!! $highlight($post->title) !!}</a></h3>
                                <p class="st-artlist__text">{!! $highlight($snippet($post)) !!}</p>
                                <p class="st-artlist__meta">{{ $post->readTimeLabel() }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
