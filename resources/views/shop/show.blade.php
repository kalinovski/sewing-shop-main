@extends('layouts.app')

@section('title', $product->meta_title ?: $product->name . ' — ' . config('shop.name'))
@section('meta_description', $product->meta_description ?: $product->short_description)

@section('content')
    <div class="bss-container bss-container--main" style="padding-bottom:80px;">
        <x-breadcrumbs :items="[
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Shop', 'url' => route('shop.index')],
            ...($product->primaryCategory() ? [['label' => $product->primaryCategory()->name, 'url' => route('shop.index', ['category' => $product->primaryCategory()->code])]] : []),
            ['label' => $product->name],
        ]" />

        <div class="bss-product-page">
            @php
                $galleryImages = $product->media
                    ->where('type', 'image')
                    ->filter(fn ($media) => in_array($media->role, ['main', 'gallery'], true))
                    ->sortBy('sort_order')
                    ->values();
            @endphp
            <div class="bss-product-gallery" data-bss-product-gallery @if($galleryImages->count() > 1) tabindex="0" @endif>
                <div class="bss-product-gallery__main">
                    @if($galleryImages->isNotEmpty())
                        @if($galleryImages->count() > 1)
                            <button type="button" class="bss-product-gallery__nav bss-product-gallery__nav--prev" data-bss-gallery-prev aria-label="Previous image">
                                <i data-lucide="chevron-left" aria-hidden="true"></i>
                            </button>
                        @endif
                        <img
                            data-bss-gallery-main
                            src="{{ $galleryImages->first()->url }}"
                            alt="{{ $galleryImages->first()->alt ?? $product->name }}"
                        >
                        @if($galleryImages->count() > 1)
                            <button type="button" class="bss-product-gallery__nav bss-product-gallery__nav--next" data-bss-gallery-next aria-label="Next image">
                                <i data-lucide="chevron-right" aria-hidden="true"></i>
                            </button>
                        @endif
                    @endif
                </div>
                @if($galleryImages->count() > 1)
                    <div class="bss-product-gallery__thumbs">
                        @foreach($galleryImages as $index => $image)
                            <button
                                type="button"
                                class="bss-product-gallery__thumb @if($index === 0) is-active @endif"
                                data-bss-gallery-thumb
                                aria-label="Show image {{ $index + 1 }}"
                                @if($index === 0) aria-current="true" @endif
                            >
                                <img src="{{ $image->url }}" alt="{{ $image->alt ?? $product->name }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bss-product-info">
                <div class="bss-product-badges">
                    @foreach($product->categories as $category)
                        <a href="{{ route('shop.index', ['category' => $category->code]) }}" class="bss-badge bss-badge--category">{{ $category->name }}</a>
                    @endforeach
                    @if($product->is_free)
                        <span class="bss-badge bss-badge--free">Free pattern</span>
                    @endif
                    @if($product->skill_level)
                        <span class="bss-badge bss-badge--level">{{ $product->skillLevelLabel() }}</span>
                    @endif
                </div>

                <h1 class="fr bss-product-info__title">{{ $product->name }}</h1>

                @if($product->short_description)
                    <p class="bss-product-info__lead">{{ $product->short_description }}</p>
                @endif

                <div class="bss-product-price">
                    <span class="fr bss-product-price__value">{{ $product->formattedPrice() }}</span>
                    <span class="bss-product-price__note">Instant PDF download</span>
                </div>

                <div class="bss-product-actions">
                    <a href="#" class="bss-btn bss-btn--primary">
                        <i data-lucide="download" aria-hidden="true"></i>
                        Buy Now — {{ $product->formattedPrice() }}
                    </a>
                    @if($etsy = $product->linkOfType('etsy'))
                        <a href="{{ $etsy->url }}" class="bss-btn bss-btn--secondary" target="_blank" rel="noopener noreferrer">
                            <i data-lucide="external-link" aria-hidden="true"></i>
                            {{ $etsy->label }}
                        </a>
                    @endif
                </div>

                @if($product->details->isNotEmpty())
                    <div class="bss-product-specs">
                        @foreach($product->details as $detail)
                            <div class="bss-product-spec">
                                @if($detail->icon)
                                    <i data-lucide="{{ $detail->icon }}" aria-hidden="true"></i>
                                @endif
                                <div>
                                    <div class="bss-product-spec__label">{{ $detail->label }}</div>
                                    <div class="bss-product-spec__value">{{ $detail->value }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @php $included = $product->listItems->where('list_type', 'included'); @endphp
                @if($included->isNotEmpty())
                    <div class="bss-included">
                        <div class="bss-included__title">What's included</div>
                        <ul class="bss-included__list">
                            @foreach($included as $item)
                                <li>
                                    <i data-lucide="check" aria-hidden="true"></i>
                                    {{ $item->content }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        @php
            $youtube = $product->linkOfType('youtube');
            $localVideos = $product->media->where('type', 'video');
            $videoThumb = $product->media->firstWhere('role', 'video_thumb');
        @endphp
        <section class="bss-product-video">
            <div class="bss-section-head">
                <span class="bss-section-head__eyebrow">Step-by-step video</span>
                <h2 class="fr bss-section-head__title">Sew along with the tutorial</h2>
            </div>
            @if($youtube)
                <a href="{{ $youtube->url }}" class="bss-video-frame" target="_blank" rel="noopener noreferrer">
                    @if($videoThumb)
                        <img src="{{ $videoThumb->url }}" alt="{{ $videoThumb->alt }}">
                    @endif
                    <span class="bss-video-frame__play" aria-hidden="true">
                        <i data-lucide="play"></i>
                    </span>
                </a>
            @elseif($localVideos->isNotEmpty())
                <div class="bss-product-video__list">
                    @foreach($localVideos as $video)
                        <video class="bss-product-video__player" controls preload="metadata" src="{{ $video->url }}">
                            Your browser does not support embedded video.
                        </video>
                    @endforeach
                </div>
            @else
                <p class="bss-product-video__placeholder">Video tutorial will appear here after purchase.</p>
            @endif
        </section>

        @php
            $downloadFiles = $product->files->where('file_type', '!=', 'video');
        @endphp
        <section class="bss-product-files">
            <div class="bss-section-head">
                <span class="bss-section-head__eyebrow">Pattern files</span>
                <h2 class="fr bss-section-head__title">What you get</h2>
            </div>
            @if($downloadFiles->isNotEmpty())
                <ul class="bss-product-files__list">
                    @foreach($downloadFiles as $file)
                        <li>
                            <a href="{{ $file->url }}" class="bss-product-files__item" download>
                                <i data-lucide="file-down" aria-hidden="true"></i>
                                <span>{{ $file->label ?: basename($file->path) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="bss-product-files__placeholder">PDF pattern files and extras will be listed here.</p>
            @endif
        </section>

        @if($product->description || $product->listItems->where('list_type', 'materials')->isNotEmpty())
            <section class="bss-product-about">
                <div>
                    @if($product->description)
                        <h2 class="fr bss-product-about__title">About this pattern</h2>
                        <div class="bss-prose">{!! $product->description !!}</div>
                    @endif

                    @php $tip = $product->listItems->firstWhere('list_type', 'tip'); @endphp
                    @if($tip)
                        <div class="bss-tip">
                            <i data-lucide="lightbulb" aria-hidden="true"></i>
                            <div>{{ $tip->content }}</div>
                        </div>
                    @endif
                </div>

                @php $materials = $product->listItems->where('list_type', 'materials'); @endphp
                @if($materials->isNotEmpty())
                    <div>
                        <h3 class="fr bss-product-about__subtitle">Materials you'll need</h3>
                        <ul class="bss-materials">
                            @foreach($materials as $item)
                                <li>{{ $item->content }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        @if($related->isNotEmpty())
            <section class="bss-related">
                <div class="bss-related__head">
                    <h2 class="fr">You might also like</h2>
                    <a href="{{ route('shop.index') }}">All patterns <i data-lucide="arrow-right" aria-hidden="true"></i></a>
                </div>
                <div class="bss-related__grid">
                    @foreach($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @if($featuredReviews->isNotEmpty())
        <x-reviews-section
            :reviews="$featuredReviews"
            heading="Loved by beginners"
            :show-summary="false"
            :all-reviews-url="route('reviews.index')"
        />
    @endif
@endsection
