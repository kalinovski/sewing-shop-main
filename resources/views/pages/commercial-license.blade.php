@extends('layouts.app')

@section('title', 'Commercial License — ' . config('shop.name'))

@php $license = config('pages.commercial_license'); @endphp

@section('content')
    <section class="bss-license-hero">
        <div class="bss-container bss-license-hero__inner">
            <span class="bss-eyebrow">Licensing</span>
            <h1 class="fr bss-license-hero__title">Commercial use, made simple</h1>
            <p class="bss-license-hero__lead">Every pattern you buy includes the right to sell the things you make. No extra fees, no confusing terms — here's exactly what's allowed.</p>
        </div>
    </section>

    <section class="bss-container bss-license-rules">
        <div class="bss-license-rules__grid">
            <div class="bss-license-card">
                <div class="bss-license-card__head">
                    <div class="bss-license-card__icon bss-license-card__icon--yes">
                        <i data-lucide="check" aria-hidden="true"></i>
                    </div>
                    <h2 class="fr bss-license-card__title">You can</h2>
                </div>
                <ul class="bss-license-list bss-license-list--yes">
                    @foreach($license['allowed'] as $item)
                        <li><i data-lucide="check" aria-hidden="true"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="bss-license-card">
                <div class="bss-license-card__head">
                    <div class="bss-license-card__icon bss-license-card__icon--no">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </div>
                    <h2 class="fr bss-license-card__title">Please don't</h2>
                </div>
                <ul class="bss-license-list bss-license-list--no">
                    @foreach($license['prohibited'] as $item)
                        <li><i data-lucide="x" aria-hidden="true"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="bss-container bss-license-tiers">
        <div class="bss-license-tiers__grid">
            @foreach($license['licenses'] as $tier)
                <div class="bss-license-tier {{ !empty($tier['cta']) ? 'bss-license-tier--featured' : '' }}">
                    <h3 class="fr bss-license-tier__name">{{ $tier['name'] }}</h3>
                    <p class="bss-license-tier__desc">{{ $tier['description'] }}</p>
                    <ul class="bss-license-tier__items">
                        @foreach($tier['items'] as $item)
                            <li><i data-lucide="check" aria-hidden="true"></i> {{ $item }}</li>
                        @endforeach
                    </ul>
                    @if(!empty($tier['cta']))
                        <a href="{{ route('pages.show', 'contact') }}?topic=Commercial+licensing" class="bss-license-tier__cta">Get Extended license</a>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="bss-license-note">{{ $license['credit_note'] }}</p>
    </section>

    <x-page-cta
        title="Questions about licensing?"
        text="We're happy to clarify anything before you start selling."
        primary-label="Contact us"
        :primary-url="route('pages.show', 'contact')"
        secondary-label="Browse patterns"
        :secondary-url="route('shop.index')"
    />
@endsection
