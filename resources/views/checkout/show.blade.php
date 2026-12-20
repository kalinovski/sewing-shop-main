@extends('layouts.app')

@section('title', __('Checkout') . ' — ' . config('shop.name'))

@section('content')
    <div class="st-wrap st-cartpage">
        <h1 class="st-cartpage__title">{{ __('Checkout') }}</h1>

        @if(session('status'))
            <div class="st-notice" role="status">{{ session('status') }}</div>
        @endif

        <div class="st-cartpage__grid">
            <div>
                <ul class="st-lines">
                    @foreach($products as $product)
                        <x-cart-line :product="$product" :owned="in_array($product->id, $owned, true)" :removable="false" />
                    @endforeach
                </ul>
                <p class="st-cartpage__edit"><a href="{{ route('cart.index') }}">{{ __('Change cart') }}</a></p>
            </div>

            <aside class="st-summary">
                <dl class="st-summary__who">
                    <dt>{{ __('Your patterns will be in your account and sent to') }}</dt>
                    <dd>{{ auth()->user()->email }}</dd>
                </dl>
                {{-- What is bought, how and when it arrives, in which currency (before paying). --}}
                <ul class="st-summary__facts">
                    <li><i class="ph ph-file-pdf" data-icon aria-hidden="true"></i> {{ __('Digital PDF sewing pattern. No physical item will be shipped.') }}</li>
                    <li><i class="ph ph-lightning" data-icon aria-hidden="true"></i> {{ __('Instant access after payment. No delivery fee.') }} {{ __('Download in your account and from the order email.') }}</li>
                    <li><i class="ph ph-currency-dollar" data-icon aria-hidden="true"></i> {{ __('You pay in US dollars (USD).') }}</li>
                    @if(\App\Services\Legal\LegalData::ready())
                        <li><i class="ph ph-scales" data-icon aria-hidden="true"></i> <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">{{ __('Terms and Conditions') }}</a> · <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">{{ __('Privacy Policy') }}</a></li>
                    @endif
                </ul>
                @php($due = $gift['due'])
                @if($total > 0)
                    <x-gift-summary :total="$total" :gift="$gift" />
                @else
                    <div class="st-total"><span>{{ __('Total') }}</span><strong>$0.00</strong></div>
                @endif

                @if($total > 0 && $due <= 0)
                    {{-- The gift card pays for everything: no payment page. --}}
                    @if($legalReady)
                    <form method="post" action="{{ route('checkout.place') }}" class="st-form" novalidate data-st-consent-form>
                        @csrf
                        @include('checkout._consents')
                        <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">
                            <i class="ph ph-gift" data-icon aria-hidden="true"></i> {{ __('Get my patterns — paid by gift card') }}
                        </button>
                    </form>
                    @else
                        <p class="st-summary__note">{{ __('Checkout is not open yet. Please try again later.') }}</p>
                    @endif
                @elseif($paymentsReady && $total > 0 && $legalReady)
                    <form method="post" action="{{ route('checkout.place') }}" class="st-form" novalidate data-st-consent-form>
                        @csrf
                        @include('checkout._consents')
                        <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">
                            <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i>
                            @foreach($consentTexts as $code => $t)<span data-l="{{ $code }}" lang="{{ $code }}" @if($code !== old('consent_locale', app()->getLocale())) hidden @endif>{!! $t['pay'] !!}</span>@endforeach
                        </button>
                    </form>
                @elseif($total <= 0)
                    <p class="st-summary__note">{!! __('You already own every pattern in your cart. Find them in :link.', ['link' => '<a href="'.e(route('account.index')).'">'.e(__('My patterns')).'</a>']) !!}</p>
                @else
                    {{-- No payment provider yet: the order stops here. --}}
                    <button type="button" class="st-btn st-btn--dark st-btn--wide st-btn--lg" disabled aria-describedby="pay-soon">
                        <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i> {{ __('Pay :amount', ['amount' => '$'.number_format($due, 2)]) }}
                    </button>
                    <div class="st-summary__note" id="pay-soon">
                        <p>{{ __('Online payment is coming soon. For now you can buy these patterns in our Etsy shop:') }}</p>
                        <ul class="st-summary__etsy">
                            @foreach($products as $product)
                                @if(! in_array($product->id, $owned, true) && $product->etsyUrl())
                                    <li><a href="{{ $product->etsyUrl() }}" target="_blank" rel="noopener noreferrer">{{ $product->displayName() }} <i class="ph ph-arrow-square-out" data-icon aria-hidden="true"></i></a></li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
