@extends('layouts.app')

@section('title', __('Your cart') . ' — ' . config('shop.name'))

@section('content')
    <div class="st-wrap st-cartpage">
        <h1 class="st-cartpage__title">{{ __('Your cart') }}</h1>

        @if(session('cart_status'))
            <div class="st-notice" role="status">{{ session('cart_status') }}</div>
        @endif

        @if($products->isEmpty())
            <div class="st-account__empty">
                <i class="ph ph-handbag-simple" data-icon aria-hidden="true"></i>
                <h2>{{ __('Your cart is empty') }}</h2>
                <p>{{ __('Find a pattern you love and press “Add to cart”.') }}</p>
                <a href="{{ route('home') }}" class="st-btn st-btn--dark st-btn--lg">{{ __('Browse patterns') }}</a>
            </div>
        @else
            <div class="st-cartpage__grid">
                <ul class="st-lines">
                    @foreach($products as $product)
                        <x-cart-line :product="$product" :owned="in_array($product->id, $owned, true)" />
                    @endforeach
                </ul>

                <aside class="st-summary">
                    <x-gift-summary :total="$total" :gift="$gift" />
                    {{-- The refund rule once more before paying (each pattern counts on its own). --}}
                    <p class="st-buyinfo__warning st-summary__rule"><i class="ph ph-info" data-icon aria-hidden="true"></i>
                        <span>{{ __(\App\Services\Legal\LegalData::texts('en')['ui']['warning']) }}
                            @if(\App\Services\Legal\LegalData::ready())<a href="{{ route('legal.terms') }}#refunds">{{ __(\App\Services\Legal\LegalData::texts('en')['ui']['refund_link']) }}</a>@endif
                            {{ __('In an order of several patterns, this applies to each pattern separately.') }}</span></p>
                    <a href="{{ route('checkout.show') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Checkout') }}</a>
                    <ul class="st-perks">
                        <li><i class="ph ph-download-simple" data-icon aria-hidden="true"></i> {{ __('Download right after payment') }}</li>
                        <li><i class="ph ph-user-check" data-icon aria-hidden="true"></i> {{ __('Your patterns stay in your account') }}</li>
                        <li><i class="ph ph-lock-simple" data-icon aria-hidden="true"></i> {{ __('Secure payment') }}</li>
                    </ul>
                    <p class="st-summary__gift"><a href="{{ route('gift-cards.index') }}"><i class="ph ph-gift" data-icon aria-hidden="true"></i> {{ __('Give a gift card') }}</a></p>
                </aside>
            </div>
        @endif
    </div>
@endsection
