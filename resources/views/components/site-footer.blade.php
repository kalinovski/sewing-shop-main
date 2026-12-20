@php
    $footerColumns = \App\Support\FooterMenu::resolve($navSections ?? collect(), (bool) ($salesEnabled ?? false));
@endphp

<footer class="st-footer">
    <div class="st-wrap">
        <div class="st-footer__news">
            <div>
                <h2 class="st-footer__news-title">{{ __('Get a free pattern') }}</h2>
                <p>{{ __('Join our newsletter: new patterns, sewing tips and a free pattern as a thank-you.') }}</p>
            </div>
            <x-newsletter-form source="footer" form-class="st-footer__news-form" button-class="st-btn st-btn--dark" />
        </div>

        <div class="st-footer__grid" style="--st-footer-cols: {{ max(1, count($footerColumns)) }}">
            @foreach($footerColumns as $column)
                <div>
                    @if($column['title'] !== '')<div class="st-footer__title">{{ $column['title'] }}</div>@endif
                    @foreach($column['links'] as $link)
                        <a href="{{ $link['href'] }}"@if($link['external']) target="_blank" rel="noopener noreferrer"@endif @if($link['cookie']) data-bss-cookie-open @endif>{{ $link['label'] }}</a>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="st-footer__bottom">
            <span>{{ __(config('shop.footer.copyright'), ['year' => date('Y')]) }}</span>
            <span>{{ __(config('shop.footer.tagline')) }}</span>
        </div>
    </div>
</footer>
