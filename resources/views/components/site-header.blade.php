@props(['active' => null, 'activeSection' => null])

@php
    $routeCategory = request()->route('category');
    // Product pages pass $activeSection (their main section) so it stays highlighted.
    $currentSection = $activeSection ?? $routeCategory?->code ?? request('category');
    $onShopRoot = request()->routeIs('shop.index');
    $navHref = fn (array $item) => isset($item['params'])
        ? route($item['route'], $item['params'])
        : (Route::has($item['route']) ? route($item['route']) : '#');
@endphp

<header class="st-header" data-st-header>
    <x-announcement-bar />

    <div class="st-header__bar">
        <button type="button" class="st-icon-btn st-header__burger" data-st-menu-open aria-label="{{ __('Open menu') }}" aria-expanded="false" aria-controls="st-drawer">
            <i class="ph ph-list" data-icon aria-hidden="true"></i>
        </button>

        <a href="{{ route('home') }}" class="st-logo">{{ config('shop.name') }}</a>

        <nav class="st-mainnav" aria-label="{{ __('Main') }}">
            @foreach(config('shop.nav') as $item)
                <a href="{{ $navHref($item) }}" @class(['is-active' => $active === $item['key']])>{{ __($item['label']) }}</a>
            @endforeach
        </nav>

        <div class="st-header__actions">
            <x-language-switcher class="st-hide-sm" />
            @auth
                <a href="{{ route('account.index') }}" @class(['st-icon-btn', 'st-hide-sm', 'is-signed-in']) aria-label="{{ __('My account') }}" title="{{ __('My account') }}">
                    <i class="ph ph-user-check" data-icon aria-hidden="true"></i>
                </a>
            @else
                <a href="{{ route('login') }}" class="st-icon-btn st-hide-sm" aria-label="{{ __('Sign in') }}" title="{{ __('Sign in') }}">
                    <i class="ph ph-user" data-icon aria-hidden="true"></i>
                </a>
            @endauth
            <button type="button" class="st-icon-btn" data-st-search-toggle aria-label="{{ __('Search') }}" aria-expanded="false" aria-controls="st-search">
                <i class="ph ph-magnifying-glass" data-icon aria-hidden="true"></i>
            </button>
            <a href="{{ auth()->check() ? route('account.saved') : route('wishlist') }}" class="st-icon-btn" aria-label="{{ __('Saved patterns') }}" title="{{ __('Saved patterns') }}">
                <i class="ph ph-heart" data-icon aria-hidden="true"></i>
                <span class="st-count" data-st-wishlist-count hidden>0</span>
            </a>
            @if($salesEnabled)
            <a href="{{ route('cart.index') }}" class="st-icon-btn" data-st-cart-open aria-label="{{ __('Cart') }}" title="{{ __('Cart') }}">
                <i class="ph ph-handbag-simple" data-icon aria-hidden="true"></i>
                <span class="st-count" data-st-cart-count @if(! ($cartCount ?? 0)) hidden @endif>{{ $cartCount ?? 0 }}</span>
            </a>
            @endif
        </div>
    </div>

    <form id="st-search" class="st-search" action="{{ route('search') }}" method="get" role="search" data-st-search hidden>
        <label for="st-search-input" class="st-visually-hidden">{{ __('Search patterns') }}</label>
        <div class="st-search__box">
            <input id="st-search-input" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" autocomplete="off"
                   placeholder="{{ __('Search patterns: phone bag, pencil case, Christmas…') }}" data-st-suggest>
        </div>
        <button type="submit" class="st-btn st-btn--dark">{{ __('Search') }}</button>
    </form>

    @if(isset($navSections) && $navSections->isNotEmpty())
        <nav class="st-subnav" aria-label="{{ __('Shop sections') }}">
            <div class="st-subnav__track">
                <a href="{{ route('shop.index') }}" @class(['is-active' => $onShopRoot])>{{ __('All') }}</a>
                @foreach($navSections as $section)
                    <a href="{{ route('shop.category', $section) }}" @class(['is-active' => $currentSection === $section->code])>{{ $section->name }}</a>
                @endforeach
            </div>
        </nav>
    @endif
</header>

{{-- Mobile menu --}}
<div id="st-drawer" class="st-drawer" data-st-drawer hidden>
    <div class="st-drawer__backdrop" data-st-menu-close></div>
    <div class="st-drawer__panel" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}">
        <div class="st-drawer__head">
            <span class="st-logo">{{ config('shop.name') }}</span>
            <button type="button" class="st-icon-btn" data-st-menu-close aria-label="{{ __('Close menu') }}">
                <i class="ph ph-x" data-icon aria-hidden="true"></i>
            </button>
        </div>
        <nav class="st-drawer__nav">
            @foreach(config('shop.nav') as $item)
                <a href="{{ $navHref($item) }}">{{ __($item['label']) }}</a>
            @endforeach
        </nav>
        <nav class="st-drawer__nav st-drawer__nav--account">
            @auth
                <a href="{{ route('account.index') }}"><i class="ph ph-user-check" data-icon aria-hidden="true"></i> {{ __('My account') }}</a>
                <a href="{{ route('account.saved') }}"><i class="ph ph-heart" data-icon aria-hidden="true"></i> {{ __('Saved patterns') }}</a>
            @else
                <a href="{{ route('login') }}"><i class="ph ph-user" data-icon aria-hidden="true"></i> {{ __('Sign in') }}</a>
                <a href="{{ route('register') }}"><i class="ph ph-user-plus" data-icon aria-hidden="true"></i> {{ __('Create an account') }}</a>
            @endauth
        </nav>
        <x-language-switcher variant="list" />
        @if(isset($navSections) && $navSections->isNotEmpty())
            <div class="st-drawer__title">{{ __('Shop sections') }}</div>
            <nav class="st-drawer__sections">
                @foreach($navSections as $section)
                    <a href="{{ route('shop.category', $section) }}">{{ $section->name }}</a>
                @endforeach
            </nav>
        @endif
    </div>
</div>
