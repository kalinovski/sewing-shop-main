@extends('layouts.app')

@php
    $section = $product->primaryCategory();
    $etsyUrl = $product->etsyUrl();
    $youtube = $product->linkOfType('youtube');
    $galleryImages = $product->media
        ->where('type', 'image')
        ->filter(fn ($media) => in_array($media->role, ['main', 'gallery'], true))
        ->sortBy(fn ($media) => [$media->role === 'main' ? 0 : 1, $media->sort_order])
        ->values();
    $localVideos = $product->media->where('type', 'video')->sortBy('sort_order')->values();
    $included = $product->listItems->where('list_type', 'included');
    $materials = $product->listItems->where('list_type', 'materials');
    $tip = $product->listItems->firstWhere('list_type', 'tip');
    $downloadFiles = $product->files->where('file_type', '!=', 'video');
    $isBundle = $product->is_bundle || $product->categories->contains('code', 'bundles');
    $isOwned = auth()->check() && in_array($product->id, auth()->user()->ownedProductIds(), true);
    $salesEnabled = \App\Models\SiteSetting::salesEnabled();
    $inCart = $salesEnabled && \App\Services\Cart::current()->has($product->id);
    $tagsIn = fn (string $group) => $product->tags->where('group', $group)->sortBy('name');
    $languages = $tagsIn('language')->pluck('name')->prepend(__('English'));
    $facts = array_filter([
        __('Skill level') => $product->skill_level ? __($product->skillLevelLabel()) : null,
        __('Sewing time') => isset(\App\Models\Product::SEW_TIMES[$product->sew_time]) ? __(\App\Models\Product::SEW_TIMES[$product->sew_time]) : null,
        __('Finished size') => isset(\App\Models\Product::SIZES[$product->size]) ? __(\App\Models\Product::SIZES[$product->size]) : null,
        __('Instructions') => $languages->implode(', '),
        __('Closure & details') => $tagsIn('construction')->pluck('name')->implode(', ') ?: null,
        __('Fabric') => $tagsIn('material')->pluck('name')->implode(', ') ?: null,
    ]);
@endphp

@section('title', $product->meta_title ?: $product->displayName() . ' — ' . __('sewing pattern') . ' — ' . config('shop.name'))
@section('meta_description', $product->meta_description ?: Str::limit(strip_tags((string) $product->short_description), 155))

@section('content')
    <div class="st-wrap" data-st-product="{{ $product->id }}">

        <div class="st-product">
            {{-- Gallery: big image with round arrows and a counter, thumbnails underneath --}}
            <div class="st-gallery" data-bss-product-gallery @if($galleryImages->count() > 1) tabindex="0" aria-label="{{ __('Photos — use arrow keys') }}" @endif>
                <div class="st-gallery__main">
                    @if($galleryImages->isNotEmpty())
                        <img data-bss-gallery-main src="{{ $galleryImages->first()->display_url }}" alt="{{ $galleryImages->first()->alt ?? $product->displayName() }}" decoding="async">
                        {{-- A video slide: its first frame with a big play button; the button opens the pop-up player. --}}
                        @foreach($localVideos as $video)
                            <button type="button" class="st-gallery__video" data-bss-gallery-video="{{ $video->id }}" data-st-dialog-open="st-video-{{ $video->id }}" aria-label="{{ __('Play video') }}" hidden>
                                <video data-src="{{ $video->url }}#t=0.5" muted playsinline preload="none" aria-hidden="true" tabindex="-1"></video>
                                <span class="st-gallery__bigplay" aria-hidden="true"><i class="ph-fill ph-play"></i></span>
                            </button>
                        @endforeach
                        @if($galleryImages->count() + $localVideos->count() > 1)
                            <button type="button" class="st-round st-gallery__nav st-gallery__nav--prev" data-bss-gallery-prev aria-label="{{ __('Previous photo') }}">
                                <i class="ph ph-caret-left" data-icon aria-hidden="true"></i>
                            </button>
                            <button type="button" class="st-round st-gallery__nav st-gallery__nav--next" data-bss-gallery-next aria-label="{{ __('Next photo') }}">
                                <i class="ph ph-caret-right" data-icon aria-hidden="true"></i>
                            </button>
                            <span class="st-gallery__counter" data-st-gallery-counter>1 / {{ $galleryImages->count() + $localVideos->count() }}</span>
                        @endif
                    @endif
                </div>
                @if($galleryImages->count() > 1 || $localVideos->isNotEmpty())
                    <div class="st-gallery__thumbs">
                        @foreach($galleryImages as $index => $image)
                            <button type="button" @class(['st-gallery__thumb', 'is-active' => $index === 0])
                                    data-bss-gallery-thumb data-bss-gallery-src="{{ $image->display_url }}"
                                    aria-label="{{ __('Show photo :n', ['n' => $index + 1]) }}" @if($index === 0) aria-current="true" @endif>
                                <img src="{{ $image->thumb_url }}" alt="{{ $image->alt ?? $product->displayName() }}" loading="lazy" decoding="async">
                            </button>
                            {{-- Videos right after the main photo, so they are seen. A slide like the photos:
                                 the arrows stop on it, and the big play button there opens the player. --}}
                            @if($index === 0)
                                @foreach($localVideos as $video)
                                    <button type="button" class="st-gallery__thumb st-gallery__thumb--video" data-bss-gallery-thumb data-bss-gallery-video-id="{{ $video->id }}"
                                            aria-label="{{ $localVideos->count() > 1 ? __('Show video :n', ['n' => $loop->index + 1]) : __('Show video') }}">
                                        <video src="{{ $video->url }}#t=0.5" muted playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
                                        <span class="st-gallery__play" aria-hidden="true"><i class="ph-fill ph-play"></i></span>
                                    </button>
                                @endforeach
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Buy box --}}
            <div class="st-buybox">
                <div class="st-buybox__sticky">
                    <div class="st-card__labels st-card__labels--static">
                        @if($product->isBestseller())<span class="st-label st-label--best"><i class="ph ph-trophy" aria-hidden="true"></i>{{ __('Bestseller') }}</span>@endif
                        @if($isBundle)<span class="st-label st-label--soft"><i class="ph ph-package" aria-hidden="true"></i>{{ __('Bundle') }}</span>@endif
                        @if($product->skill_level)<span class="st-label st-label--level">{{ __($product->skillLevelLabel()) }}</span>@endif
                    </div>

                    <h1 class="st-buybox__title">{{ $product->displayName() }}</h1>

                    @if($reviewAggregate)
                        <a href="{{ route('reviews.index') }}" class="st-rating">
                            <span class="st-stars" aria-hidden="true">★★★★★</span>
                            {{ number_format((float) $reviewAggregate->average_rating, 1) }}
                            · {{ __(':count reviews on Etsy', ['count' => number_format($reviewAggregate->total_count)]) }}
                        </a>
                    @endif

                    @if($product->hasPrice())
                        <div class="st-buybox__price">
                            {{ $product->formattedPrice() }}
                            @if($product->hasDiscount())
                                <s>{{ $product->formattedComparePrice() }}</s>
                            @endif
                        </div>
                    @endif

                    @if($product->short_description)
                        <p class="st-buybox__lead">{{ Str::limit(strip_tags((string) $product->short_description), 220) }}</p>
                    @endif

                    @if($salesEnabled && $product->hasPrice())
                        @include('shop._purchase-info')
                    @endif

                    <div class="st-buybox__actions">
                        @include('shop._buy-button', ['wide' => true])
                        @if($etsyUrl)
                            <a href="{{ $etsyUrl }}" @class(['st-btn st-btn--wide st-btn--lg', 'st-btn--outline' => $salesEnabled && $product->hasPrice(), 'st-btn--dark' => ! ($salesEnabled && $product->hasPrice())]) target="_blank" rel="noopener noreferrer">
                                {{ __('Buy on Etsy') }}
                                <i class="ph ph-arrow-square-out" data-icon aria-hidden="true"></i>
                            </a>
                        @endif
                        <button type="button" class="st-btn st-btn--ghost st-btn--wide" data-st-wish="{{ $product->id }}" aria-pressed="false">
                            <i class="ph ph-heart" data-icon aria-hidden="true"></i>
                            <span data-st-wish-text>{{ __('Save for later') }}</span>
                        </button>
                    </div>

                    <ul class="st-perks">
                        <li><i class="ph ph-download-simple" data-icon aria-hidden="true"></i> {{ __('Instant PDF download, print at home') }}</li>
                        <li><i class="ph ph-video-camera" data-icon aria-hidden="true"></i> {{ __('Step-by-step video tutorial (QR code in the PDF)') }}</li>
                        @if($languages->count() > 1)
                            <li><i class="ph ph-translate" data-icon aria-hidden="true"></i> {{ __('Instructions in :languages', ['languages' => $languages->implode(', ')]) }}</li>
                        @endif
                        <li><i class="ph ph-ruler" data-icon aria-hidden="true"></i> {{ __('Measurements in cm, A4 & US Letter') }}</li>
                    </ul>

                    {{-- Accordions --}}
                    <div class="st-accordion">
                        @if($product->description)
                            <button type="button" class="st-acc-btn" data-st-dialog-open="st-desc" aria-haspopup="dialog">
                                {{ __('Description') }}
                                <i class="ph ph-arrows-out-simple" data-icon aria-hidden="true"></i>
                            </button>
                        @endif

                        <details open>
                            <summary>{{ __('About this pattern') }}</summary>
                            <dl class="st-specs">
                                @foreach($facts as $label => $value)
                                    <div><dt>{{ __($label) }}</dt><dd>{{ $value }}</dd></div>
                                @endforeach
                            </dl>
                        </details>

                        @if($included->isNotEmpty() || $downloadFiles->isNotEmpty())
                            <details>
                                <summary>{{ __('What\'s included') }}</summary>
                                <ul class="st-checklist">
                                    @foreach($included as $item)
                                        <li>{{ $item->content }}</li>
                                    @endforeach
                                    @foreach($downloadFiles as $file)
                                        <li>{{ $file->label ?: basename($file->path) }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif

                        @if($materials->isNotEmpty())
                            <details>
                                <summary>{{ __('Materials you\'ll need') }}</summary>
                                <ul class="st-checklist">
                                    @foreach($materials as $item)
                                        <li>{{ $item->content }}</li>
                                    @endforeach
                                </ul>
                                @if($tip)
                                    <p class="st-tip"><strong>{{ __('Tip:') }}</strong> {{ $tip->content }}</p>
                                @endif
                            </details>
                        @endif

                        @if($product->details->isNotEmpty())
                            <details>
                                <summary>{{ __('Details') }}</summary>
                                <dl class="st-specs">
                                    @foreach($product->details as $detail)
                                        <div><dt>{{ $detail->label }}</dt><dd>{{ $detail->value }}</dd></div>
                                    @endforeach
                                </dl>
                            </details>
                        @endif
                        <details>
                            <summary>{{ __('Download & license') }}</summary>
                            <p>{{ __('This is a digital pattern — nothing is shipped. Your files are ready to download right after payment.') }}</p>
                            <p>{{ __('You may sew and sell finished items in small batches. Please do not share or resell the PDF itself.') }}
                                <a href="{{ route('pages.show', 'commercial-license') }}">{{ __('Read the license') }}</a>.</p>
                        </details>
                    </div>

                    {{-- Keywords in the page's language (translated tags); a click searches the translations too. --}}
                    @if($product->keywords->isNotEmpty())
                        <p class="st-taglist">
                            <span>{{ __('Keywords:') }}</span>
                            @foreach($product->keywords as $keyword)
                                <a href="{{ route('search', ['q' => $keyword->name]) }}">{{ $keyword->name }}</a>@if(! $loop->last),@endif
                            @endforeach
                        </p>
                    @endif

                    @if($product->tags->isNotEmpty())
                        <p class="st-taglist">
                            <span>{{ __('Tags:') }}</span>
                            @foreach($product->tags as $tag)
                                @php $tagUrl = \App\Services\Catalog\CatalogFilters::tagUrl($tag); @endphp
                                @if($tagUrl)
                                    <a href="{{ $tagUrl }}">{{ $tag->name }}</a>{{ $loop->last ? '' : ',' }}
                                @else
                                    {{ $tag->name }}{{ $loop->last ? '' : ',' }}
                                @endif
                            @endforeach
                        </p>
                    @endif
                </div>
            </div>

            {{-- Compact "You may also like" under the photos (after the buy box on mobile) --}}
            @if($alsoLike->isNotEmpty())
                <section class="st-alsolike" aria-labelledby="also-like-title">
                    <div class="st-alsolike__head">
                        <h2 id="also-like-title">{{ __('You may also like') }}</h2>
                        @if($section)
                            <a href="{{ route('shop.category', $section) }}" class="st-seeall">{{ __('More :name', ['name' => Str::lower($section->name)]) }}</a>
                        @endif
                    </div>
                    <div class="st-alsolike__grid">
                        @foreach($alsoLike->take(4) as $item)
                            <x-product-card :product="$item" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Other patterns of the same collection (series) --}}
        @if($collection && $collectionProducts->isNotEmpty())
            <section class="st-collection" aria-labelledby="collection-title">
                <div class="st-collection__head">
                    <div>
                        <h2 id="collection-title" class="st-collection__title">{{ __('More from the :name collection', ['name' => $collection->name]) }}</h2>
                        <p class="st-collection__desc">{{ __('Patterns from the same series as :name.', ['name' => $product->displayName()]) }}</p>
                    </div>
                    <a href="{{ route('shop.collection', $collection) }}" class="st-seeall">{{ __('View all :count', ['count' => $collectionProducts->count() + 1]) }}</a>
                </div>
                <x-product-carousel :products="$collectionProducts" :label="__('More from the :name collection', ['name' => $collection->name])" />
            </section>
        @endif

        {{-- Picked by hand in the manager --}}
        @if($related->isNotEmpty())
            <section class="st-collection">
                <div class="st-collection__head">
                    <div>
                        <h2 class="st-collection__title">{{ __('Pairs well with') }}</h2>
                        <p class="st-collection__desc">{{ __('Patterns that go together with :name.', ['name' => $product->displayName()]) }}</p>
                    </div>
                </div>
                <x-product-carousel :products="$related" :label="__('Pairs well with')" />
            </section>
        @endif

        <section class="st-collection" data-st-recent hidden>
            <div class="st-collection__head">
                <h2 class="st-collection__title">{{ __('Recently viewed') }}</h2>
            </div>
            <div class="st-grid st-grid--4" data-st-recent-list></div>
        </section>

    </div>

    @if($product->description)
        <dialog id="st-desc" class="st-modal" aria-labelledby="st-desc-title">
            <div class="st-modal__head">
                @if($galleryImages->isNotEmpty())
                    <img class="st-modal__thumb" src="{{ $galleryImages->first()->thumb_url }}" alt="" decoding="async">
                @endif
                <div class="st-modal__heading">
                    <h2 id="st-desc-title">{{ $product->displayName() }}</h2>
                    @if($product->hasPrice())
                        <div class="st-modal__price">{{ $product->formattedPrice() }}</div>
                    @endif
                </div>
                <button type="button" class="st-modal__close" data-st-dialog-close aria-label="{{ __('Close') }}">
                    <i class="ph ph-x" data-icon aria-hidden="true"></i>
                </button>
            </div>
            <div class="st-modal__body st-prose">{!! $product->description !!}</div>
            <div class="st-modal__foot">
                @if($salesEnabled && $product->hasPrice())
                    @include('shop._purchase-info', ['compact' => true])
                @endif
                @include('shop._buy-button', ['wide' => false])
                @if($etsyUrl)
                    @if($salesEnabled && $product->hasPrice())
                        <a href="{{ $etsyUrl }}" class="st-modal__etsy" target="_blank" rel="noopener noreferrer">{{ __('or buy on Etsy') }}</a>
                    @else
                        <a href="{{ $etsyUrl }}" class="st-btn st-btn--dark st-btn--lg" target="_blank" rel="noopener noreferrer">
                            {{ __('Buy on Etsy') }} <i class="ph ph-arrow-square-out" data-icon aria-hidden="true"></i>
                        </a>
                    @endif
                @endif
            </div>
        </dialog>
    @endif
    @foreach($localVideos as $video)
        <dialog id="st-video-{{ $video->id }}" class="st-modal st-modal--video" aria-label="{{ __('Video') }}">
            <button type="button" class="st-modal__close st-modal__close--video" data-st-dialog-close aria-label="{{ __('Close') }}">
                <i class="ph ph-x" data-icon aria-hidden="true"></i>
            </button>
            <video class="st-modal__video" src="{{ $video->url }}" controls playsinline preload="none" data-st-dialog-autoplay></video>
        </dialog>
    @endforeach
@endsection
