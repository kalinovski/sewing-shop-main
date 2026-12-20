{{-- Gift card letter: the amount and the code are the stars; big type, printable. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ __('Your gift card') }}</title>
</head>
<body style="margin:0;padding:0;background:#fbfaf7;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbfaf7;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e6e1d8;border-radius:12px;">
                <tr>
                    <td style="padding:28px 32px 8px;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:#2f5d50;font-weight:bold;">
                        {{ config('shop.name') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 32px 0;font-family:Arial,Helvetica,sans-serif;color:#1e1c1a;">
                        <h1 style="margin:0 0 12px;font-size:28px;line-height:1.3;">
                            {{ $card->recipient_name ? __('Dear :name,', ['name' => $card->recipient_name]) : __('Hello!') }}
                        </h1>
                        <p style="margin:0 0 16px;font-size:19px;line-height:1.55;">
                            {{ $from ? __(':from has sent you a gift card for sewing patterns at :shop.', ['from' => $from, 'shop' => config('shop.name')]) : __('You have received a gift card for sewing patterns at :shop.', ['shop' => config('shop.name')]) }}
                        </p>
                        @if($card->message)
                            <div style="margin:0 0 20px;padding:16px 20px;background:#f6f2ea;border-left:4px solid #2f5d50;border-radius:6px;font-family:Georgia,'Times New Roman',serif;font-size:19px;line-height:1.55;font-style:italic;white-space:pre-line;">{{ $card->message }}@if($from)<br><span style="font-style:normal;font-size:17px;">— {{ $from }}</span>@endif</div>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#2f5d50;border-radius:12px;">
                            <tr>
                                <td align="center" style="padding:28px 20px;font-family:Arial,Helvetica,sans-serif;color:#ffffff;">
                                    <div style="font-size:16px;letter-spacing:2px;text-transform:uppercase;opacity:.85;">{{ __('Gift card') }}</div>
                                    <div style="font-size:48px;font-weight:bold;line-height:1.2;margin:6px 0 16px;">{{ $amount }}</div>
                                    <div style="font-size:15px;opacity:.85;margin-bottom:6px;">{{ __('Your code') }}</div>
                                    <div style="display:inline-block;background:#ffffff;color:#1e1c1a;font-family:'Courier New',Courier,monospace;font-size:24px;font-weight:bold;letter-spacing:2px;padding:12px 18px;border-radius:8px;">{{ $card->code }}</div>
                                    @if($card->expires_at)
                                        <div style="font-size:15px;opacity:.85;margin-top:12px;">{{ __('Valid until :date', ['date' => $card->expires_at->translatedFormat('j F Y')]) }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 32px 8px;font-family:Arial,Helvetica,sans-serif;color:#1e1c1a;">
                        <h2 style="margin:0 0 10px;font-size:21px;">{{ __('How to use it') }}</h2>
                        <ol style="margin:0 0 16px;padding-left:22px;font-size:18px;line-height:1.6;">
                            <li>{{ __('Choose the patterns you like and add them to your cart.') }}</li>
                            <li>{{ __('In the cart, type the code above into “Gift card”.') }}</li>
                            <li>{{ __('The amount comes off your total. Anything left on the card stays for next time.') }}</li>
                        </ol>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:4px 32px 28px;">
                        <a href="{{ $shopUrl }}" style="display:inline-block;background:#2f5d50;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:21px;font-weight:bold;text-decoration:none;padding:18px 36px;border-radius:10px;">{{ __('Choose my patterns') }}</a>
                    </td>
                </tr>
            </table>
            <p style="margin:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#8a837a;">{{ __('Keep this email: the code is all you need.') }} {{ config('shop.name') }} · {{ config('shop.tagline') }}</p>
        </td>
    </tr>
</table>
</body>
</html>
