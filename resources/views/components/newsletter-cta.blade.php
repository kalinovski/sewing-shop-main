@props(['image' => null])

<div class="bss-newsletter">
    <div class="bss-newsletter__content">
        <span class="bss-eyebrow bss-eyebrow--accent">Free Patterns</span>
        <h2 class="fr bss-newsletter__title">Get a free pattern in your inbox</h2>
        <p>Join the studio newsletter and we'll send you a beginner pattern to download today, plus new tutorials each week.</p>
        <form action="#" method="post" class="bss-newsletter__form">
            @csrf
            <input type="email" name="email" placeholder="your@email.com" required>
            <button type="submit" class="bss-newsletter__submit">Send it</button>
        </form>
        <div class="bss-newsletter__note">No spam. Unsubscribe anytime.</div>
    </div>
    <div class="bss-newsletter__image">
        <img src="{{ $image ?? asset('images/placeholder-product.png') }}" alt="Folded fabric and pattern">
    </div>
</div>
