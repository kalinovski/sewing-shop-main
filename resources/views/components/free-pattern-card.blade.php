@props(['pattern'])

<div class="bss-free-pattern">
    <div class="bss-free-pattern__image">
        <img src="{{ asset('images/placeholder-product.png') }}" alt="{{ $pattern['title'] }}" loading="lazy">
        <span class="bss-free-pattern__badge">Free</span>
    </div>
    <div class="bss-free-pattern__body">
        <div class="bss-free-pattern__level">{{ $pattern['level'] }}</div>
        <div class="fr bss-free-pattern__title">{{ $pattern['title'] }}</div>
        <a href="#get" class="bss-free-pattern__cta">
            <i data-lucide="lock" aria-hidden="true"></i>
            Get it free
        </a>
    </div>
</div>
