<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-favicon />
    <title>@yield('title', config('shop.name'))</title>
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @endif
    {{-- Every page exists in each language: tell search engines about the others. --}}
    @if(! isset($exception) && request()->isMethod('GET'))
        <link rel="canonical" href="{{ \App\Support\Locales::urlFor(app()->getLocale()) }}">
        @foreach(\App\Support\Locales::all() as $code => $name)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ \App\Support\Locales::urlFor($code) }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Locales::urlFor(\App\Support\Locales::default()) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,600&display=swap" rel="stylesheet">
    {{-- Icons: Phosphor (regular; the fill set is used for active hearts and rating stars) --}}
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/fill/style.css">
    {{-- bss.css: legacy styles still used inside Learn / Blog / Reviews / Pages. store.css: the storefront. --}}
    <link rel="stylesheet" href="{{ asset('css/bss.css') }}?v={{ filemtime(public_path('css/bss.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
    @stack('styles')
</head>
<body class="st-body">
    <a href="#main" class="st-skip">{{ __('Skip to content') }}</a>
    <div class="bss-page st-page">
        <x-site-header :active="$activeNav ?? null" :active-section="$activeSection ?? null" />

        <main id="main" class="bss-main @yield('main_class')">
            @yield('content')
        </main>

        <x-site-footer />
    </div>

    @if(\App\Models\SiteSetting::salesEnabled())
    <dialog id="st-cart" class="st-cartpanel" aria-labelledby="st-cart-title" data-st-cartpanel>
        <div class="st-cartpanel__inner" data-st-cart-content></div>
    </dialog>
    @endif

    <x-cookie-consent />
    <x-language-suggest />

    <script>window.ST = {
        cardsUrl: @json(route('shop.cards')),
        searchUrl: @json(route('search')),
        suggestUrl: @json(route('search.suggest')),
        wishlistUrl: @json(route('wishlist')),
        cartPanelUrl: @json(route('cart.panel')),
        checkoutUrl: @json(route('checkout.show')),
        csrf: @json(csrf_token()),
        user: @json(auth()->check()),
        wishSyncUrl: @json(auth()->check() ? route('account.wishlist.sync') : null),
        i18n: @json(collect(config('js-strings'))->mapWithKeys(fn ($s) => [$s => __($s)])),
        wishToggleUrl: @json(auth()->check() ? url('/account/wishlist') : null),
    };</script>
    <script src="{{ asset('js/bss.js') }}?v={{ filemtime(public_path('js/bss.js')) }}"></script>
    <script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}"></script>
    @stack('scripts')
</body>
</html>
