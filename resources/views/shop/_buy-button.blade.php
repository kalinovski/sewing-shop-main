{{-- Main buy action on the product page and in the description pop-up.
     With "Продажа на сайте" off in the manager this renders nothing and "Buy on Etsy" becomes the main button. --}}
@if($isOwned)
    <a href="{{ route('account.index') }}" @class(['st-btn st-btn--outline st-btn--lg', 'st-btn--wide' => $wide])>
        <i class="ph ph-check-circle" data-icon aria-hidden="true"></i> {{ __('You own this pattern — download') }}
    </a>
@elseif($salesEnabled && $product->hasPrice())
    @if($inCart)
        <a href="{{ route('checkout.show') }}" @class(['st-btn st-btn--dark st-btn--lg', 'st-btn--wide' => $wide]) data-st-in-cart="{{ $product->id }}">
            <i class="ph ph-handbag-simple" data-icon aria-hidden="true"></i> {{ __('In your cart — checkout') }}
        </a>
    @else
        <form method="post" action="{{ route('cart.add', $product->id) }}" data-st-cart-form data-st-cart-add="{{ $product->id }}" @class(['st-buyform', 'st-buyform--wide' => $wide])>
            @csrf
            <button type="submit" @class(['st-btn st-btn--dark st-btn--lg', 'st-btn--wide' => $wide])>
                <i class="ph ph-handbag-simple" data-icon aria-hidden="true"></i>
                {{ __('Add to cart — :price', ['price' => $product->formattedPrice()]) }}
            </button>
        </form>
    @endif
@endif
