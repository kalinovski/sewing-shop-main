{{--
    Copy of the contract for the customer to keep (attached to the order email, downloadable from the order):
    the accepted Terms with the seller's details as they were, the order, both consents and their times.
--}}
@php
    use App\Services\Legal\LegalData;
    $snap = $order->consent_snapshot ?? [];
    $fmt = fn ($t) => $t ? $t->copy()->utc()->format('Y-m-d H:i:s').' UTC' : '—';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $terms['title'] }} — {{ $order->number }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1e1c1a; max-width: 820px; margin: 24px auto; padding: 0 16px; line-height: 1.55; }
        h1 { font-size: 24px; } h2 { font-size: 19px; margin-top: 26px; } h3 { font-size: 16px; }
        table { border-collapse: collapse; width: 100%; } td, th { border: 1px solid #ddd; padding: 6px 8px; text-align: left; vertical-align: top; }
        dl div { display: flex; gap: 12px; } dt { min-width: 200px; color: #5c5650; } dd { margin: 0; }
        .box { background: #f6f2ea; padding: 12px 14px; border-radius: 8px; }
        .muted { color: #5c5650; font-size: 14px; }
        mark { background: #ffe58a; }
    </style>
</head>
<body>
    <h1>{{ $terms['title'] }} · {{ $order->number }}</h1>
    <p class="muted">
        {{ __('Order') }}: {{ $order->number }} · {{ __('Order date') }}: {{ $fmt($order->created_at) }} · {{ __('Payment confirmed') }}: {{ $fmt($order->paid_at) }}<br>
        {{ __('Terms version') }}: {{ $order->terms_version }} · {{ __('Privacy Policy version') }}: {{ $order->privacy_version }} · {{ __('Consent version') }}: {{ $order->digital_consent_version }}
    </p>

    <h2>{{ __('Your order') }}</h2>
    <table>
        <tr><th>#</th><th>{{ __('Item') }}</th><th>{{ __('Price') }}</th><th>{{ __('Paid') }}</th></tr>
        @foreach($order->items as $item)
            <tr>
                <td>{{ $order->number }}-{{ $item->id }}</td>
                <td>{{ $item->product_name }} — {{ LegalData::line('type', $lang) }}</td>
                <td>${{ number_format((float) $item->price, 2) }} USD</td>
                <td>${{ number_format($item->chargedTotal(), 2) }} USD</td>
            </tr>
        @endforeach
        <tr><td colspan="3"><strong>{{ __('Total paid') }}</strong>@if((float) $order->gift_card_amount > 0) ({{ __('gift card') }}: ${{ number_format((float) $order->gift_card_amount, 2) }})@endif</td><td><strong>${{ number_format((float) $order->total, 2) }} USD</strong></td></tr>
    </table>

    <h2>{{ __('Your confirmations') }}</h2>
    <div class="box">
        <p>☑ {{ $snap['shown']['privacy'] ?? '' }}</p>
        <p>☑ {{ $snap['shown']['digital'] ?? '' }}</p>
        <p class="muted">{{ __('Confirmed at') }}: {{ $fmt($order->privacy_accepted_at) }} ({{ __('language') }}: {{ $snap['shown_language'] ?? $order->consent_locale }})</p>
        <h3>{{ $fullTitle }}</h3>
        <p>{{ $snap['shown']['full'] ?? '' }}</p>
        @if(($snap['shown_language'] ?? 'en') !== 'en' && ! empty($snap['english']))
            <h3>English</h3>
            <p>☑ {{ $snap['english']['privacy'] ?? '' }}</p>
            <p>☑ {{ $snap['english']['digital'] ?? '' }}</p>
            <p>{{ $snap['english']['full'] ?? '' }}</p>
        @endif
    </div>

    <h2>{{ $terms['title'] }}</h2>
    @foreach($terms['sections'] as $section)
        <h3>{{ $section['title'] }}</h3>
        @foreach($section['items'] as $item)
            @if(isset($item['label_html']))
                <dl><div><dt>{!! $item['label_html'] !!}</dt><dd>{!! $item['html'] !!}</dd></div></dl>
            @else
                <p>{!! $item['html'] !!}</p>
            @endif
        @endforeach
        @if($section['id'] === 'refunds')
            <div class="box"><p>{!! $terms['eu_html'] !!}</p><p>{!! $terms['model_form_html'] !!}</p></div>
        @endif
    @endforeach
</body>
</html>
