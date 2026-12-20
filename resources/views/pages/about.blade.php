@extends('layouts.app')

@section('title', ($page?->meta_title ?: __('About')) . ' — ' . config('shop.name'))
@if($page?->meta_description)
    @section('meta_description', $page->meta_description)
@endif

@section('content')
    <section class="bss-about-hero bss-container">
        <span class="bss-eyebrow">{{ __('Our Story') }}</span>
        <h1 class="fr bss-about-hero__title">{{ __('Sewing should feel joyful, not intimidating.') }}</h1>
        <p class="bss-about-hero__lead">{{ __('Beginner Sewing Studio makes easy PDF patterns and clear video tutorials, so anyone can finish their very first project — and want to start the next.') }}</p>
    </section>

    <section class="bss-container bss-about-wide-image">
        <img src="{{ $heroImage }}" alt="{{ __('Behind the scenes at Beginner Sewing Studio') }}">
    </section>

    <section class="bss-container bss-about-story">
        <div class="bss-about-story__grid">
            <div class="bss-about-story__image">
                <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ __('Hands at the sewing machine') }}">
            </div>
            <div>
                <span class="bss-eyebrow">{{ __('How it started') }}</span>
                <h2 class="fr bss-about-story__title">{{ __('One clear pattern at a time') }}</h2>
                <p class="bss-about-story__text">{{ __('It began with a simple frustration: most patterns assume you already know how to sew. So we started writing the kind of instructions we wished we\'d had — tested, illustrated, and paired with a video for every tricky step.') }}</p>
                <p class="bss-about-story__text">{{ __('Today, thousands of beginners have made their first pouch, bag, and gift with us.') }}</p>
            </div>
        </div>
    </section>

    <section class="bss-container bss-about-gallery">
        <div class="bss-about-gallery__head">
            <span class="bss-eyebrow">{{ __('Behind the scenes') }}</span>
            <h2 class="fr bss-section-title">{{ __('Made with care') }}</h2>
        </div>
        <div class="bss-about-gallery__grid">
            @foreach(['Fabric flat lay', 'Pinning a pattern', 'Finished makes'] as $alt)
                <div class="bss-about-gallery__item">
                    <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ __($alt) }}">
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-about-values">
        <div class="bss-container bss-about-values__grid">
            @foreach(config('pages.about.values') as $value)
                <div class="bss-about-value">
                    <div class="bss-about-value__icon">
                        <i class="ph ph-{{ $value['icon'] }}" data-icon aria-hidden="true"></i>
                    </div>
                    <h3 class="fr bss-about-value__title">{{ __($value['title']) }}</h3>
                    <p class="bss-about-value__text">{{ __($value['text']) }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-container bss-about-quote">
        <i data-icon class="ph ph-quotes bss-about-quote__icon" aria-hidden="true"></i>
        <blockquote class="fr bss-about-quote__text">"{{ __(config('pages.about.quote')) }}"</blockquote>
        <div class="bss-about-quote__author">
            <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ config('pages.about.founder.name') }}" class="bss-about-quote__avatar">
            <div>
                <div class="bss-about-quote__name">{{ config('pages.about.founder.name') }}</div>
                <div class="bss-about-quote__role">{{ __(config('pages.about.founder.role')) }}</div>
            </div>
        </div>
    </section>

    <x-page-cta
        :title="__('Make your first thing')"
        :text="__('Start with a free pattern, or browse the shop and pick something you love.')"
        :primary-label="__('Get a free pattern')"
        :primary-url="route('free-patterns.index')"
        :secondary-label="__('Shop patterns')"
        :secondary-url="route('shop.index')"
    />
@endsection
