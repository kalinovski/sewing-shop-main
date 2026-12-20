@props(['pattern'])

<div class="bss-free-pattern">
    <div class="bss-free-pattern__image">
        <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ __($pattern['title']) }}" loading="lazy">
        <span class="bss-free-pattern__badge">{{ __('Free') }}</span>
    </div>
    <div class="bss-free-pattern__body">
        <div class="bss-free-pattern__level">{{ __($pattern['level']) }}</div>
        <div class="fr bss-free-pattern__title">{{ __($pattern['title']) }}</div>
        <a href="#get" class="bss-free-pattern__cta">
            <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i>
            {{ __('Get it free') }}
        </a>
    </div>
</div>
