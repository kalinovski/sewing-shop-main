@extends('layouts.app')

@section('title', 'About — ' . config('shop.name'))

@section('content')
    <section class="bss-about-hero bss-container">
        <span class="bss-eyebrow">Our Story</span>
        <h1 class="fr bss-about-hero__title">Sewing should feel joyful, not intimidating.</h1>
        <p class="bss-about-hero__lead">Beginner Sewing Studio makes easy PDF patterns and clear video tutorials, so anyone can finish their very first project — and want to start the next.</p>
    </section>

    <section class="bss-container bss-about-wide-image">
        <img src="{{ $heroImage }}" alt="Behind the scenes at Beginner Sewing Studio">
    </section>

    <section class="bss-container bss-about-story">
        <div class="bss-about-story__grid">
            <div class="bss-about-story__image">
                <img src="{{ asset('images/placeholder-product.png') }}" alt="Hands at the sewing machine">
            </div>
            <div>
                <span class="bss-eyebrow">How it started</span>
                <h2 class="fr bss-about-story__title">One clear pattern at a time</h2>
                <p class="bss-about-story__text">It began with a simple frustration: most patterns assume you already know how to sew. So we started writing the kind of instructions we wished we'd had — tested, illustrated, and paired with a video for every tricky step.</p>
                <p class="bss-about-story__text">Today, thousands of beginners have made their first pouch, bag, and gift with us.</p>
            </div>
        </div>
    </section>

    <section class="bss-container bss-about-gallery">
        <div class="bss-about-gallery__head">
            <span class="bss-eyebrow">Behind the scenes</span>
            <h2 class="fr bss-section-title">Made with care</h2>
        </div>
        <div class="bss-about-gallery__grid">
            @foreach(['Fabric flat lay', 'Pinning a pattern', 'Finished makes'] as $alt)
                <div class="bss-about-gallery__item">
                    <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ $alt }}">
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-about-values">
        <div class="bss-container bss-about-values__grid">
            @foreach(config('pages.about.values') as $value)
                <div class="bss-about-value">
                    <div class="bss-about-value__icon">
                        <i data-lucide="{{ $value['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <h3 class="fr bss-about-value__title">{{ $value['title'] }}</h3>
                    <p class="bss-about-value__text">{{ $value['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-container bss-about-quote">
        <i data-lucide="quote" class="bss-about-quote__icon" aria-hidden="true"></i>
        <blockquote class="fr bss-about-quote__text">"{{ config('pages.about.quote') }}"</blockquote>
        <div class="bss-about-quote__author">
            <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ config('pages.about.founder.name') }}" class="bss-about-quote__avatar">
            <div>
                <div class="bss-about-quote__name">{{ config('pages.about.founder.name') }}</div>
                <div class="bss-about-quote__role">{{ config('pages.about.founder.role') }}</div>
            </div>
        </div>
    </section>

    <x-page-cta
        title="Make your first thing"
        text="Start with a free pattern, or browse the shop and pick something you love."
        primary-label="Get a free pattern"
        :primary-url="route('free-patterns.index')"
        secondary-label="Shop patterns"
        :secondary-url="route('shop.index')"
    />
@endsection
