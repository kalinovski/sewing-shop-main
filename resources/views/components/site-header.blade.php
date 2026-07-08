@props(['active' => null])

<header class="bss-header">
    <x-announcement-bar />

    <nav class="bss-nav">
        <a href="{{ route('home') }}" class="bss-logo">
            <span class="fr bss-logo__title">{{ config('shop.name') }}</span>
            <span class="bss-logo__tagline">{{ config('shop.tagline') }}</span>
        </a>

        <div class="bss-links" data-bss-links>
            @foreach(config('shop.nav') as $item)
                @php
                    $href = isset($item['params'])
                        ? route($item['route'], $item['params'])
                        : (Route::has($item['route']) ? route($item['route']) : '#');
                    $isActive = $active === $item['key'];
                @endphp
                <a href="{{ $href }}" @class(['is-active' => $isActive])>{{ $item['label'] }}</a>
            @endforeach
        </div>

        <div class="bss-nav-actions">
            <i data-lucide="search" aria-hidden="true"></i>
            <div class="bss-cart-wrap" title="Cart">
                <i data-lucide="shopping-bag" aria-hidden="true"></i>
                <span class="bss-cart-badge">0</span>
            </div>
            <button type="button" class="bss-burger" data-bss-burger aria-label="Menu" aria-expanded="false">
                <i data-lucide="menu" aria-hidden="true"></i>
            </button>
        </div>
    </nav>
</header>
