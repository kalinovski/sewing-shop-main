@extends('layouts.app')

@section('title', __('Test payment') . ' — ' . config('shop.name'))

@section('content')
    <div class="st-wrap">
        <div class="st-auth">
            <div class="st-notice st-notice--warn">{{ __('Test mode: no real money is taken. The real payment page will replace this one.') }}</div>
            <h1 class="st-auth__title">{{ __('Order :number', ['number' => $order->number]) }}</h1>
            <ul class="st-testpay">
                @foreach($order->items as $item)
                    <li><span>{{ $item->product_name }}</span><span>{{ $item->formattedPrice() }}</span></li>
                @endforeach
                @if((float) $order->gift_card_amount > 0)
                    <li><span>{{ __('Gift card') }}</span><span>−${{ number_format((float) $order->gift_card_amount, 2) }}</span></li>
                @endif
                <li class="st-testpay__total"><span>{{ __('To pay') }}</span><span>{{ $order->formattedTotal() }}</span></li>
            </ul>
            <form method="post" action="{{ route('payments.test.pay', $order) }}">
                @csrf
                <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Pay :amount (test)', ['amount' => $order->formattedTotal()]) }}</button>
            </form>
            <form method="post" action="{{ route('payments.test.cancel', $order) }}" class="st-testpay__cancel">
                @csrf
                <button type="submit" class="st-btn st-btn--ghost st-btn--wide">{{ __('Cancel payment') }}</button>
            </form>
        </div>
    </div>
@endsection
