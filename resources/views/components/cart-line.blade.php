@props(['product', 'owned' => false, 'removable' => true])

@php $img = $product->mainImageMedia(); @endphp

<li class="st-line">
    <a href="{{ route('shop.show', $product) }}" class="st-line__img" tabindex="-1" aria-hidden="true">
        @if($img)<img src="{{ $img->thumb_url }}" alt="" loading="lazy" decoding="async">@endif
    </a>
    <div class="st-line__body">
        <a href="{{ route('shop.show', $product) }}" class="st-line__name">{{ $product->displayName() }}</a>
        <div class="st-line__meta">{{ __('PDF pattern · instant download') }}</div>
        @if($owned)
            <div class="st-line__owned"><i class="ph ph-check-circle" data-icon aria-hidden="true"></i> {{ __('You already own this pattern, so it won\'t be charged again.') }}</div>
        @endif
        @if($removable)
            <form method="post" action="{{ route('cart.remove', $product->id) }}" data-st-cart-form>
                @csrf
                @method('DELETE')
                <button type="submit" class="st-line__remove">{{ __('Remove') }}</button>
            </form>
        @endif
    </div>
    <div @class(['st-line__price', 'is-owned' => $owned])>{{ $product->formattedPrice() }}</div>
</li>
