@extends('layouts.app')

@section('title', config('shop.name') . ' — Sewing patterns for beginners')

@section('content')
    <section class="bss-container bss-home-hero">
        <div class="bss-home-hero__grid">
            <div class="bss-home-hero__content">
                <span class="bss-home-hero__badge">
                    <span class="bss-home-hero__badge-dot"></span>
                    Made for total beginners
                </span>
                <h1 class="fr bss-home-hero__title">Beautiful sewing<br>projects for beginners.</h1>
                <p class="bss-home-hero__lead">
                    Easy PDF patterns with step-by-step video tutorials. Print at home, sew today, make something you'll love.
                </p>
                <div class="bss-home-hero__actions">
                    <a href="{{ route('shop.index') }}" class="bss-btn bss-btn--primary">
                        Shop Patterns
                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('learn.index') }}" class="bss-btn bss-btn--secondary">
                        <i data-lucide="play-circle" aria-hidden="true"></i>
                        Learn to Sew
                    </a>
                </div>
                <div class="bss-home-hero__trust">
                    <span><i data-lucide="download" aria-hidden="true"></i> Instant download</span>
                    <span><i data-lucide="video" aria-hidden="true"></i> Video for every step</span>
                </div>
            </div>
            <div class="bss-home-hero__visual">
                <div class="bss-home-hero__photo">
                    <img src="{{ $heroImage }}" alt="Sewing studio atmosphere">
                </div>
                <div class="bss-home-hero__float">
                    <div class="bss-home-hero__float-icon">
                        <i data-lucide="scissors" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="fr bss-home-hero__float-value">{{ config('home.stats.pattern_count') }} patterns</div>
                        <div class="bss-home-hero__float-label">{{ config('home.stats.pattern_count_label') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if($featuredProducts->isNotEmpty())
        <section class="bss-container bss-home-shop">
            <div class="bss-section-head-row">
                <div>
                    <span class="bss-eyebrow">Shop Patterns</span>
                    <h2 class="fr bss-section-title">Find your next make</h2>
                </div>
                <a href="{{ route('shop.index') }}" class="bss-section-link">
                    View all patterns <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="bss-home-product-grid bss-home-product-grid--featured">
                @foreach($featuredProducts as $product)
                    <x-home-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    @if($reviews->isNotEmpty())
        <div class="bss-home-reviews">
            <x-reviews-section
                :reviews="$reviews"
                :average-rating="$reviewAggregate?->average_rating ?? 4.9"
                :total-reviews="$reviewAggregate?->total_count ?? 1300"
                :all-reviews-url="route('reviews.index')"
            />
        </div>
    @endif

    @if($blogPosts->isNotEmpty())
        <section class="bss-container bss-home-blog">
            <div class="bss-section-head-row">
                <div>
                    <span class="bss-eyebrow">From the Blog</span>
                    <h2 class="fr bss-section-title">Ideas, guides & inspiration</h2>
                </div>
                <a href="{{ route('blog.index') }}" class="bss-section-link">
                    Read the blog <i data-lucide="arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="bss-blog-grid">
                @foreach($blogPosts as $post)
                    <x-blog-post-card :post="$post" />
                @endforeach
            </div>
        </section>
    @endif
@endsection
