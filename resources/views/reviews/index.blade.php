@extends('layouts.app')

@section('title', 'Reviews — ' . config('shop.name'))

@section('content')
    <section class="bss-reviews-page-hero">
        <div class="bss-container">
            <x-breadcrumbs :items="[
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Reviews'],
            ]" />

            <h1 class="fr bss-reviews-page-hero__title">What beginners are saying</h1>
            <p class="bss-reviews-page-hero__lead">Every review below is from a verified buyer on Etsy. These first makes are why we do this.</p>

            <div class="bss-reviews-page-panel">
                <x-rating-panel
                    :average-rating="$reviewAggregate?->average_rating ?? 4.9"
                    :total-reviews="$reviewAggregate?->total_count ?? 1342"
                    :distribution="config('pages.reviews.distribution')"
                />
            </div>
        </div>
    </section>

    <section class="bss-container bss-reviews-page-grid">
        <div class="bss-reviews-grid">
            @foreach($reviews as $review)
                <x-review-card :review="$review" />
            @endforeach
        </div>
    </section>

    <section class="bss-container bss-reviews-page-cta">
        <p class="bss-reviews-page-cta__text">Ready to make your first thing?</p>
        <a href="{{ route('shop.index') }}" class="bss-reviews-page-cta__btn">
            Shop patterns <i data-lucide="arrow-right" aria-hidden="true"></i>
        </a>
    </section>
@endsection
