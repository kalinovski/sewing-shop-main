@extends('layouts.app')

@section('title', __('Sewing patterns with video tutorials') . ' — ' . config('shop.name'))
@section('meta_description', __('Easy PDF sewing patterns with step-by-step photos and video tutorials: phone bags, pencil cases, organizers, gifts and more.'))

@section('content')
    <div class="st-wrap st-home">
        <section class="st-hero" aria-labelledby="hero-title">
            <div class="st-hero__text">
                <span class="st-hero__badge">{{ __(':count PDF patterns · video tutorial for each', ['count' => $totalCount]) }}</span>
                <h1 id="hero-title">{{ __('Sew Bags & Accessories You’ll Love') }}</h1>
                <p>{{ __('Step-by-step PDF sewing patterns with a video tutorial for every project. Beginner-friendly, instant download.') }}</p>
                <div class="st-hero__actions">
                    <a href="{{ route('shop.index') }}" class="st-btn st-btn--dark">{{ __('Explore Patterns') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
                    <a href="{{ route('learn.index') }}" class="st-btn st-btn--ghost">{{ __('Watch Tutorials') }}</a>
                </div>
                <p class="st-hero__trust">
                    @if($rating)
                        <span class="st-hero__stars" aria-label="{{ __('Rated :rating out of 5', ['rating' => $rating]) }}">★★★★★</span>
                    @endif
                    @if($happySewists)
                        <span>{{ __(':count+ happy sewists', ['count' => number_format($happySewists)]) }}</span>
                        <span aria-hidden="true">·</span>
                    @endif
                    <span>{{ __('Instant PDF download') }}</span>
                </p>
            </div>
            <div class="st-hero__photo">
                <img src="{{ asset('images/hero/hero-sewing.webp') }}"
                     srcset="{{ asset('images/hero/hero-sewing-800.webp') }} 800w, {{ asset('images/hero/hero-sewing.webp') }} 1255w"
                     sizes="(max-width: 1023px) 100vw, 760px"
                     width="1255" height="941" alt="{{ __('Hands guiding fabric under a sewing machine foot') }}" fetchpriority="high">
            </div>
        </section>

        <ul class="st-perksbar" aria-label="{{ __('What you get with every pattern') }}">
            <li>
                <i class="ph ph-download-simple" data-icon aria-hidden="true"></i>
                <span><strong>{{ __('Instant PDF Download') }}</strong>{{ __('Get the pattern files and print at home right away') }}</span>
            </li>
            <li>
                <i class="ph ph-monitor-play" data-icon aria-hidden="true"></i>
                <span><strong>{{ __('Video Tutorials') }}</strong>{{ __('Step-by-step sew-along video for every project') }}</span>
            </li>
            <li>
                <i class="ph ph-list-numbers" data-icon aria-hidden="true"></i>
                <span><strong>{{ __('Step-by-Step Written Instructions') }}</strong>{{ __('Every step explained in detail, with photos') }}</span>
            </li>
            <li>
                <i class="ph ph-heart" data-icon aria-hidden="true"></i>
                <span><strong>{{ __('Beginner Friendly') }}</strong>{{ __('Clear diagrams and simple steps, even for a first project') }}</span>
            </li>
        </ul>

        <section class="st-cats" aria-labelledby="sec-categories">
            <div class="st-home__sectionhead st-cats__head">
                <div>
                    <h2 id="sec-categories">{{ __('Shop by Category') }}</h2>
                    <p>{{ __('Browse patterns by type') }}</p>
                </div>
                <a href="{{ route('shop.index') }}" class="st-home__viewall">{{ __('View all patterns') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
            </div>
            <div class="st-cats__grid">
                @foreach($categoryTiles as $tile)
                    <a href="{{ route('shop.category', $tile['category']) }}" class="st-cat">
                        @if($tile['image'])
                            <img src="{{ $tile['image']->card_url }}" alt="" loading="lazy" decoding="async">
                        @endif
                        <span class="st-cat__label">
                            <span class="st-cat__name">{{ $tile['category']->name }}</span>
                            <span class="st-cat__count">{{ $tile['category']->products_total === 1 ? __(':count pattern', ['count' => $tile['category']->products_total]) : __(':count patterns', ['count' => $tile['category']->products_total]) }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></span>
                        </span>
                    </a>
                @endforeach
                @php($catCount = $categoryTiles->count())
                {{-- The «All patterns» tile fills the rest of the last row, whatever the column count. --}}
                <a href="{{ route('shop.index') }}" class="st-cat st-cat--all" style="--span4: {{ 4 - $catCount % 4 }}; --span3: {{ 3 - $catCount % 3 }}; --span2: {{ 2 - $catCount % 2 }}">
                    <span class="st-cat__label">
                        <span class="st-cat__name">{{ __('All patterns') }}</span>
                        <span class="st-cat__count">{{ __(':count patterns', ['count' => $totalCount]) }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></span>
                    </span>
                </a>
            </div>
        </section>

        @if($collections->isNotEmpty())
            <section class="st-home__section st-colls" aria-labelledby="sec-collections">
                <div class="st-home__sectionhead">
                    <div>
                        <h2 id="sec-collections">{{ __('Shop by Collection') }}</h2>
                        <p>{{ __('Patterns designed to go together') }}</p>
                    </div>
                </div>
                <div class="st-colls__grid">
                    @foreach($collections as $collection)
                        @php($more = $collection->products_count - $collection->previewProducts->count())
                        <a href="{{ route('shop.collection', $collection) }}" class="st-coll">
                            <span class="st-coll__head">
                                <span class="st-coll__name">{{ $collection->name }}</span>
                                <span class="st-coll__count">{{ $collection->products_count === 1 ? __(':count pattern', ['count' => $collection->products_count]) : __(':count patterns', ['count' => $collection->products_count]) }}</span>
                            </span>
                            <span class="st-coll__tiles" style="--rest: {{ 4 - $collection->previewProducts->count() }}">
                                @foreach($collection->previewProducts as $product)
                                    <span class="st-coll__tile">
                                        @if($image = $product->mainImageMedia())
                                            <img src="{{ $image->card_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
                                        @endif
                                    </span>
                                @endforeach
                                <span class="st-coll__tile st-coll__tile--all">
                                    @if($more > 0)
                                        <span class="st-coll__more">+{{ $more }}</span>
                                    @endif
                                    <span class="st-coll__view">{{ __('View all') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if($bestsellers->isNotEmpty())
            <section class="st-home__section st-home__section--best" aria-labelledby="sec-bestsellers">
                <div class="st-home__sectionhead">
                    <h2 id="sec-bestsellers">{{ __('Bestsellers') }}</h2>
                    <a href="{{ route('shop.index', ['sort' => 'popular']) }}" class="st-home__viewall">{{ __('View all') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
                </div>
                @include('partials.home-grid', [
                    'products' => $bestsellers,
                    'seeAllUrl' => $totalCount > 5 ? route('shop.index', ['sort' => 'popular']) : null,
                    'seeAllLabel' => __('See all :count patterns', ['count' => $totalCount]),
                ])
            </section>
        @endif

        @foreach($sections as $section)
            <section class="st-home__section" aria-labelledby="sec-{{ $section->code }}">
                <div class="st-home__sectionhead">
                    <h2 id="sec-{{ $section->code }}"><a href="{{ route('shop.category', $section) }}">{{ $section->name }}</a></h2>
                    <a href="{{ route('shop.category', $section) }}" class="st-home__viewall">{{ __('View all') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
                </div>
                @include('partials.home-grid', [
                    'products' => $section->homeProducts,
                    'seeAllUrl' => $section->products_total > 5 ? route('shop.category', $section) : null,
                    'seeAllLabel' => __('See all :count', ['count' => $section->products_total]),
                ])
            </section>
        @endforeach

        <section class="st-home__section" data-st-recent hidden>
            <div class="st-home__sectionhead">
                <h2>{{ __('Recently viewed') }}</h2>
            </div>
            <div class="st-grid st-grid--4" data-st-recent-list></div>
        </section>
    </div>
@endsection
