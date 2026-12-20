@extends('layouts.app')

@section('title', __('Free Patterns') . ' — ' . config('shop.name'))

@section('content')
    <section class="bss-free-hero" id="get">
        <div class="bss-container bss-free-hero__grid">
            <div>
                <span class="bss-free-hero__badge">
                    <i class="ph ph-gift" data-icon aria-hidden="true"></i>
                    {{ __('100% free') }}
                </span>
                <h1 class="fr bss-free-hero__title">{{ __('Free sewing patterns') }}</h1>
                <p class="bss-free-hero__lead">{{ __('Join the studio newsletter and get instant access to the full free-pattern library — plus a new beginner tutorial each week.') }}</p>
                <x-newsletter-form source="free-patterns" form-class="bss-free-hero__form" :button="__('Send my pattern')" :placeholder="__('your@email.com')" />
                <div class="bss-free-hero__note">
                    <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i>
                    {{ __('No spam. Unsubscribe anytime.') }}
                </div>
            </div>
            <div class="bss-free-hero__image">
                <img src="{{ $heroImage }}" alt="{{ __('Free pattern preview — printed pattern and fabric') }}">
            </div>
        </div>
    </section>

    <section class="bss-container bss-free-steps">
        <div class="bss-free-steps__grid">
            @foreach(config('pages.free_patterns.steps') as $step)
                <div class="bss-free-step">
                    <div class="bss-free-step__icon">
                        <i class="ph ph-{{ $step['icon'] }}" data-icon aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="fr bss-free-step__title">{{ __($step['title']) }}</div>
                        <p class="bss-free-step__text">{{ __($step['text']) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-container bss-free-library">
        <div class="bss-free-library__head">
            <span class="bss-eyebrow">{{ __('The free library') }}</span>
            <h2 class="fr bss-section-title">{{ __('Unlock all of these') }}</h2>
            <p>{{ __('Every pattern below is yours the moment you sign up.') }}</p>
        </div>
        <div class="bss-free-library__grid">
            @foreach(config('pages.free_patterns.library') as $pattern)
                <x-free-pattern-card :pattern="$pattern" />
            @endforeach
        </div>
    </section>

    <x-page-cta
        :title="__('One email. The whole library.')"
        :text="__('Sign up once and every free pattern lands in your inbox — plus first access to new releases.')"
    >
        <a href="#get" class="bss-page-cta__btn bss-page-cta__btn--primary bss-page-cta__btn--inline">
            <i class="ph ph-download-simple" data-icon aria-hidden="true"></i>
            {{ __('Get the free patterns') }}
        </a>
    </x-page-cta>
@endsection
