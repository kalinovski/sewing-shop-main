@extends('layouts.app')

@section('title', ($page?->meta_title ?: __('Commercial License')) . ' — ' . config('shop.name'))
@if($page?->meta_description)
    @section('meta_description', $page->meta_description)
@endif

@php $license = config('pages.commercial_license'); @endphp

@section('content')
    @if(app()->getLocale() !== 'en')
        <div class="bss-container"><p class="bss-license-note">{{ __('This page was translated automatically. If anything is unclear, the English version prevails.') }} <a href="{{ \App\Support\Locales::urlFor('en') }}">English</a></p></div>
    @endif

    <section class="bss-license-hero">
        <div class="bss-container bss-license-hero__inner">
            <span class="bss-eyebrow">{{ __('Licensing') }}</span>
            <h1 class="fr bss-license-hero__title">{{ __('Commercial use, made simple') }}</h1>
            <p class="bss-license-hero__lead">{{ __('Every pattern you buy includes the right to sell the things you make. No extra fees, no confusing terms — here\'s exactly what\'s allowed.') }}</p>
        </div>
    </section>

    <section class="bss-container bss-license-rules">
        <div class="bss-license-rules__grid">
            <div class="bss-license-card">
                <div class="bss-license-card__head">
                    <div class="bss-license-card__icon bss-license-card__icon--yes">
                        <i class="ph ph-check" data-icon aria-hidden="true"></i>
                    </div>
                    <h2 class="fr bss-license-card__title">{{ __('You can') }}</h2>
                </div>
                <ul class="bss-license-list bss-license-list--yes">
                    @foreach($license['allowed'] as $item)
                        <li><i class="ph ph-check" data-icon aria-hidden="true"></i> {{ __($item) }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="bss-license-card">
                <div class="bss-license-card__head">
                    <div class="bss-license-card__icon bss-license-card__icon--no">
                        <i class="ph ph-x" data-icon aria-hidden="true"></i>
                    </div>
                    <h2 class="fr bss-license-card__title">{{ __('Please don\'t') }}</h2>
                </div>
                <ul class="bss-license-list bss-license-list--no">
                    @foreach($license['prohibited'] as $item)
                        <li><i class="ph ph-x" data-icon aria-hidden="true"></i> {{ __($item) }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="bss-container bss-license-tiers">
        <div class="bss-license-tiers__grid">
            @foreach($license['licenses'] as $tier)
                <div class="bss-license-tier {{ !empty($tier['cta']) ? 'bss-license-tier--featured' : '' }}">
                    <h3 class="fr bss-license-tier__name">{{ __($tier['name']) }}</h3>
                    <p class="bss-license-tier__desc">{{ __($tier['description']) }}</p>
                    <ul class="bss-license-tier__items">
                        @foreach($tier['items'] as $item)
                            <li><i class="ph ph-check" data-icon aria-hidden="true"></i> {{ __($item) }}</li>
                        @endforeach
                    </ul>
                    @if(!empty($tier['cta']))
                        <a href="{{ route('pages.show', 'contact') }}?topic=Commercial+licensing" class="bss-license-tier__cta">{{ __('Get Extended license') }}</a>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="bss-license-note">{{ __($license['credit_note']) }}</p>
    </section>

    <x-page-cta
        :title="__('Questions about licensing?')"
        :text="__('We\'re happy to clarify anything before you start selling.')"
        :primary-label="__('Contact us')"
        :primary-url="route('pages.show', 'contact')"
        :secondary-label="__('Browse patterns')"
        :secondary-url="route('shop.index')"
    />
@endsection
