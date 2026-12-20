@props(['image' => null])

<div class="bss-newsletter">
    <div class="bss-newsletter__content">
        <span class="bss-eyebrow bss-eyebrow--accent">{{ __('Free Patterns') }}</span>
        <h2 class="fr bss-newsletter__title">{{ __('Get a free pattern in your inbox') }}</h2>
        <p>{{ __('Join the studio newsletter and we\'ll send you a beginner pattern to download today, plus new tutorials each week.') }}</p>
        <x-newsletter-form source="home" form-class="bss-newsletter__form" button-class="bss-newsletter__submit" :button="__('Send it')" :placeholder="__('your@email.com')" />
        <div class="bss-newsletter__note">{{ __('No spam. Unsubscribe anytime.') }}</div>
    </div>
    <div class="bss-newsletter__image">
        <img src="{{ $image ?? asset('images/placeholder-product.png') }}" alt="{{ __('Folded fabric and pattern') }}">
    </div>
</div>
