@extends('account.layout')

@section('title', __('My patterns') . ' — ' . config('shop.name'))

@section('account')
    @if($purchases->isEmpty())
        <div class="st-account__empty">
            <i class="ph ph-file-arrow-down" data-icon aria-hidden="true"></i>
            <h2>{{ __('No patterns here yet') }}</h2>
            <p>{{ __('Patterns you buy on this site will appear here, ready to download at any time.') }}</p>
            <a href="{{ route('home') }}" class="st-btn st-btn--dark st-btn--lg">{{ __('Browse patterns') }}</a>
        </div>
    @else
        <ul class="st-lines st-account__purchases">
            @foreach($purchases as $item)
                <x-purchase-line :item="$item" :date="$item->order->paid_at" />
            @endforeach
        </ul>

        @if($orders->isNotEmpty())
            <section class="st-orders" aria-labelledby="orders-title">
                <h2 id="orders-title">{{ __('Order history') }}</h2>
                <table class="st-orders__table">
                    <thead><tr><th scope="col">{{ __('Order') }}</th><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Total') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td><a href="{{ route('account.order', $order) }}">{{ $order->number }}</a></td>
                                <td>{{ ($order->paid_at ?? $order->created_at)->format('j M Y') }}</td>
                                <td>{{ $order->formattedTotal() }}</td>
                                <td>{{ __($order->statusLabel()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    @endif

    <aside class="st-account__help">
        <h2>{{ __('Bought a pattern on Etsy?') }}</h2>
        <p>{!! __('Your files are in your Etsy account: open <strong>Etsy → You → Purchases and reviews</strong>, then press <strong>Download files</strong> next to the pattern.') !!}</p>
        <p>{!! __('Can\'t find them? :link and we\'ll help.', ['link' => '<a href="'.e(route('pages.show', 'contact')).'">'.e(__('Write to us')).'</a>']) !!}</p>
    </aside>
@endsection
