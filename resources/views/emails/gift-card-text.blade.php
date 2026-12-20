{!! config('shop.name') !!}

{!! $card->recipient_name ? __('Dear :name,', ['name' => $card->recipient_name]) : __('Hello!') !!}

{!! $from ? __(':from has sent you a gift card for sewing patterns at :shop.', ['from' => $from, 'shop' => config('shop.name')]) : __('You have received a gift card for sewing patterns at :shop.', ['shop' => config('shop.name')]) !!}
@if($card->message)

"{!! $card->message !!}"@if($from) — {!! $from !!}@endif

@endif

{!! mb_strtoupper(__('Gift card')) !!}: {!! $amount !!}
{!! __('Your code') !!}: {!! $card->code !!}
@if($card->expires_at)
{!! __('Valid until :date', ['date' => $card->expires_at->translatedFormat('j F Y')]) !!}
@endif

{!! __('How to use it') !!}:
1. {!! __('Choose the patterns you like and add them to your cart.') !!}
2. {!! __('In the cart, type the code above into “Gift card”.') !!}
3. {!! __('The amount comes off your total. Anything left on the card stays for next time.') !!}

{!! __('Choose my patterns') !!}: {!! $shopUrl !!}

{!! __('Keep this email: the code is all you need.') !!}
