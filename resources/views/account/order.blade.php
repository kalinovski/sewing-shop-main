@extends('account.layout')

@section('title', __('Order :number', ['number' => $order->number]) . ' — ' . config('shop.name'))

@section('account')
    @php($giftCard = $order->isGiftCardPurchase() ? $order->purchasedGiftCards->first() : null)

    @if(session('thanks') && $order->isPaid())
        <div class="st-thanks" role="status">
            <i class="ph ph-confetti" data-icon aria-hidden="true"></i>
            <div>
                <h2>{{ __('Thank you for your order!') }}</h2>
                @if($giftCard)
                    <p>{!! __('The gift card has been sent to :email. It can take a minute or two to arrive.', ['email' => '<strong>'.e($giftCard->recipient_email).'</strong>']) !!}</p>
                @else
                    <p>{!! __('Your patterns are ready. Download them below. They will always be waiting for you in :link.', ['link' => '<a href="'.e(route('account.index')).'">'.e(__('My patterns')).'</a>']) !!}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="st-orderhead">
        <h2>{{ __('Order :number', ['number' => $order->number]) }}</h2>
        <p>{{ ($order->paid_at ?? $order->created_at)->translatedFormat('j F Y') }} · {{ __($order->statusLabel()) }} · ${{ number_format((float) $order->subtotal, 2) }}</p>
    </div>

    @if($giftCard)
        <div class="st-giftorder">
            <i class="ph ph-gift" data-icon aria-hidden="true"></i>
            <div>
                <h3>{{ __('Gift card :amount', ['amount' => \App\Models\GiftCard::money($giftCard->initial_amount)]) }}</h3>
                <dl>
                    <dt>{{ __('Sent to') }}</dt>
                    <dd>{{ $giftCard->recipient_name ? $giftCard->recipient_name.' · ' : '' }}{{ $giftCard->recipient_email }}</dd>
                    <dt>{{ __('Status') }}</dt>
                    <dd>
                        @if($giftCard->status === \App\Models\GiftCard::ACTIVE && $giftCard->delivered_at)
                            {{ __('Sent on :date', ['date' => $giftCard->delivered_at->translatedFormat('j F Y')]) }}
                        @elseif($giftCard->status === \App\Models\GiftCard::PENDING)
                            {{ __('Will be sent as soon as the payment arrives') }}
                        @else
                            {{ __('Switched off — please contact us') }}
                        @endif
                    </dd>
                    @if($giftCard->message)
                        <dt>{{ __('Your message') }}</dt>
                        <dd class="st-giftorder__msg">{{ $giftCard->message }}</dd>
                    @endif
                </dl>
            </div>
        </div>
    @else
        <ul class="st-lines st-account__purchases">
            @foreach($order->items as $item)
                @if($order->isPaid())
                    <x-purchase-line :item="$item" />
                @else
                    <li class="st-line"><div class="st-line__body"><span class="st-line__name">{{ $item->product_name }}</span></div><div class="st-line__price">{{ $item->formattedPrice() }}</div></li>
                @endif
            @endforeach
        </ul>
    @endif

    @if((float) $order->gift_card_amount > 0)
        <dl class="st-ordertotals">
            <dt>{{ __('Patterns') }}</dt><dd>${{ number_format((float) $order->subtotal, 2) }}</dd>
            <dt>{{ __('Paid by gift card :code', ['code' => $order->giftCard?->maskedCode()]) }}</dt><dd>−${{ number_format((float) $order->gift_card_amount, 2) }}</dd>
            @if((float) $order->total > 0)
                <dt>{{ __('Paid by card') }}</dt><dd>{{ $order->formattedTotal() }}</dd>
            @endif
        </dl>
    @endif

    @if(session('status'))
        <div class="st-notice" role="status">{{ session('status') }}</div>
    @endif

    {{-- The contract copy stays available here even if the email went missing. --}}
    @if($order->isPaid() && ! $giftCard && $order->consent_snapshot)
        <div class="st-orderdocs">
            <a href="{{ route('account.order.contract', $order) }}"><i class="ph ph-file-text" data-icon aria-hidden="true"></i> {{ __('Download the copy of your contract and confirmations') }}</a>
            <form method="post" action="{{ route('account.order.resend', $order) }}">
                @csrf
                <button type="submit" class="st-linkbtn">{{ __('Send the order confirmation again') }}</button>
            </form>
        </div>
    @endif

    <p class="st-cartpage__edit"><a href="{{ route('account.index') }}">{{ __('← All my patterns') }}</a></p>
@endsection
