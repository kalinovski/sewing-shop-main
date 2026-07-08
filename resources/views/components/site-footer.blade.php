@php
    $social = config('shop.social');
@endphp

<footer class="bss-footer">
    <div class="bss-container">
        <div class="bss-footer__grid">
            <div>
                <div class="fr bss-footer__brand">{{ config('shop.name') }}</div>
                <p class="bss-footer__desc">{{ config('shop.footer.description') }}</p>
                <div class="bss-footer__social">
                    @if($social['instagram'] ?? null)
                        <a href="{{ $social['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram">IG</a>
                    @endif
                    @if($social['youtube'] ?? null)
                        <a href="{{ $social['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">
                            <i data-lucide="play" style="width:18px;height:18px;color:#D3C9DE;fill:#D3C9DE;"></i>
                        </a>
                    @endif
                    @if($social['pinterest'] ?? null)
                        <a href="{{ $social['pinterest'] }}" target="_blank" rel="noopener noreferrer" aria-label="Pinterest">P</a>
                    @endif
                </div>
            </div>

            <div>
                <div class="bss-footer__col-title">Shop</div>
                <div class="bss-footer__links">
                    {{-- TODO: подставить категории из БД --}}
                    <a href="{{ Route::has('shop.index') ? route('shop.index', ['category' => 'bags']) : '#' }}">Bags</a>
                    <a href="{{ Route::has('shop.index') ? route('shop.index', ['category' => 'pouches']) : '#' }}">Pouches</a>
                    <a href="{{ Route::has('shop.index') ? route('shop.index', ['category' => 'organizers']) : '#' }}">Organizers</a>
                    <a href="{{ Route::has('shop.index') ? route('shop.index', ['category' => 'bundles']) : '#' }}">Bundles</a>
                </div>
            </div>

            <div>
                <div class="bss-footer__col-title">Learn</div>
                <div class="bss-footer__links">
                    <a href="{{ Route::has('learn.index') ? route('learn.index') : '#' }}">Sewing basics</a>
                    <a href="{{ Route::has('learn.index') ? route('learn.index') : '#' }}">Video tutorials</a>
                    <a href="{{ Route::has('free-patterns.index') ? route('free-patterns.index') : '#' }}">Free patterns</a>
                    <a href="{{ Route::has('blog.index') ? route('blog.index') : '#' }}">Blog</a>
                </div>
            </div>

            <div>
                <div class="bss-footer__col-title">Studio</div>
                <div class="bss-footer__links">
                    <a href="{{ Route::has('pages.show') ? route('pages.show', 'about') : '#' }}">About</a>
                    <a href="{{ Route::has('pages.show') ? route('pages.show', 'faq') : '#' }}">FAQ</a>
                    <a href="{{ Route::has('pages.show') ? route('pages.show', 'contact') : '#' }}">Contact</a>
                    <a href="{{ Route::has('pages.show') ? route('pages.show', 'commercial-license') : '#' }}">Commercial license</a>
                </div>
            </div>
        </div>

        <div class="bss-footer__bottom">
            <span>{{ config('shop.footer.copyright') }}</span>
            <span>{{ config('shop.footer.tagline') }}</span>
        </div>
    </div>
</footer>
