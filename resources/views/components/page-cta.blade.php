@props([
    'title',
    'text' => null,
    'primaryLabel' => null,
    'primaryUrl' => null,
    'secondaryLabel' => null,
    'secondaryUrl' => null,
])

<section class="bss-container bss-page-cta-wrap">
    <div class="bss-page-cta">
        <h2 class="fr bss-page-cta__title">{{ __($title) }}</h2>
        @if($text)
            <p class="bss-page-cta__text">{{ __($text) }}</p>
        @endif
        @if($primaryLabel || $secondaryLabel)
            <div class="bss-page-cta__actions">
                @if($primaryLabel && $primaryUrl)
                    <a href="{{ $primaryUrl }}" class="bss-page-cta__btn bss-page-cta__btn--primary">{{ __($primaryLabel) }}</a>
                @endif
                @if($secondaryLabel && $secondaryUrl)
                    <a href="{{ $secondaryUrl }}" class="bss-page-cta__btn bss-page-cta__btn--secondary">{{ __($secondaryLabel) }}</a>
                @endif
            </div>
        @endif
        {{ $slot }}
    </div>
</section>
