<div class="st-cartpanel__head">
    <h2 id="st-cart-title">{{ __('Your cart') }} @if($products->isNotEmpty())<span>({{ $products->count() }})</span>@endif</h2>
    <button type="button" class="st-modal__close" data-st-cart-close aria-label="{{ __('Close cart') }}">
        <i class="ph ph-x" data-icon aria-hidden="true"></i>
    </button>
</div>

@if($products->isEmpty())
    <div class="st-cartpanel__empty">
        <p>{{ __('Your cart is empty.') }}</p>
        <a href="{{ route('home') }}" class="st-btn st-btn--outline">{{ __('Browse patterns') }}</a>
    </div>
@else
    <ul class="st-lines st-cartpanel__body">
        @foreach($products as $product)
            <x-cart-line :product="$product" />
        @endforeach
    </ul>
    <div class="st-cartpanel__foot">
        <div class="st-total"><span>{{ __('Total') }}</span><strong>${{ number_format($total, 2) }}</strong></div>
        <a href="{{ route('checkout.show') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Checkout') }}</a>
        <a href="{{ route('cart.index') }}" class="st-cartpanel__link">{{ __('View cart') }}</a>
    </div>
@endif
