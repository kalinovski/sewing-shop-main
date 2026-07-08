@extends('layouts.app')

@section('title', 'Free Patterns — ' . config('shop.name'))

@section('content')
    <section class="bss-free-hero" id="get">
        <div class="bss-container bss-free-hero__grid">
            <div>
                <span class="bss-free-hero__badge">
                    <i data-lucide="gift" aria-hidden="true"></i>
                    100% free
                </span>
                <h1 class="fr bss-free-hero__title">Free sewing patterns</h1>
                <p class="bss-free-hero__lead">Join the studio newsletter and get instant access to the full free-pattern library — plus a new beginner tutorial each week.</p>
                <form action="#" method="post" class="bss-free-hero__form">
                    @csrf
                    <input type="email" name="email" placeholder="your@email.com" required>
                    <button type="submit">Send my pattern</button>
                </form>
                <div class="bss-free-hero__note">
                    <i data-lucide="lock" aria-hidden="true"></i>
                    No spam. Unsubscribe anytime.
                </div>
            </div>
            <div class="bss-free-hero__image">
                <img src="{{ $heroImage }}" alt="Free pattern preview — printed pattern and fabric">
            </div>
        </div>
    </section>

    <section class="bss-container bss-free-steps">
        <div class="bss-free-steps__grid">
            @foreach(config('pages.free_patterns.steps') as $step)
                <div class="bss-free-step">
                    <div class="bss-free-step__icon">
                        <i data-lucide="{{ $step['icon'] }}" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="fr bss-free-step__title">{{ $step['title'] }}</div>
                        <p class="bss-free-step__text">{{ $step['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bss-container bss-free-library">
        <div class="bss-free-library__head">
            <span class="bss-eyebrow">The free library</span>
            <h2 class="fr bss-section-title">Unlock all of these</h2>
            <p>Every pattern below is yours the moment you sign up.</p>
        </div>
        <div class="bss-free-library__grid">
            @foreach(config('pages.free_patterns.library') as $pattern)
                <x-free-pattern-card :pattern="$pattern" />
            @endforeach
        </div>
    </section>

    <x-page-cta
        title="One email. The whole library."
        text="Sign up once and every free pattern lands in your inbox — plus first access to new releases."
    >
        <a href="#get" class="bss-page-cta__btn bss-page-cta__btn--primary bss-page-cta__btn--inline">
            <i data-lucide="download" aria-hidden="true"></i>
            Get the free patterns
        </a>
    </x-page-cta>
@endsection
