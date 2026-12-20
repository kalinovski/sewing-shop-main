@extends('layouts.app')

@section('title', __('Gift cards') . ' — ' . config('shop.name'))
@section('meta_description', __('Give a sewing gift: a :shop gift card, sent by email in minutes.', ['shop' => config('shop.name')]))

@php
    $user = auth()->user();
    $oldAmount = old('amount', '25');
    $isOther = $oldAmount === 'other';
    $previewAmount = $isOther ? (old('custom_amount') ?: '—') : $oldAmount;
    $sendTo = old('send_to', 'recipient');
@endphp

@section('content')
    <div class="st-wrap st-giftpage">
        <header class="st-gifthero">
            <div>
                <h1>{{ __('Gift cards') }}</h1>
                <p class="st-gifthero__lead">{{ __('A thoughtful present for someone who loves to sew. We send it by email in minutes — they choose the patterns they like.') }}</p>
                <ul class="st-gifthero__perks">
                    <li><i class="ph ph-envelope-simple" data-icon aria-hidden="true"></i> {{ __('Arrives by email right after payment') }}</li>
                    <li><i class="ph ph-wallet" data-icon aria-hidden="true"></i> {{ __('Can be spent bit by bit — what is left stays on the card') }}</li>
                    <li><i class="ph ph-infinity" data-icon aria-hidden="true"></i> {{ config('shop.gift_cards.expire_months') ? __('Valid for :count months', ['count' => config('shop.gift_cards.expire_months')]) : __('Never expires') }}</li>
                </ul>
            </div>
            <div class="st-giftcard-preview" aria-hidden="true">
                <span class="st-giftcard-preview__brand">{{ config('shop.name') }}</span>
                <span class="st-giftcard-preview__label">{{ __('Gift card') }}</span>
                <span class="st-giftcard-preview__amount">$<span data-st-gift-preview>{{ $previewAmount }}</span></span>
                <span class="st-giftcard-preview__code">XXXX-XXXX-XXXX-XXXX</span>
            </div>
        </header>

        @if(session('status'))
            <div class="st-notice st-notice--warn" role="status">{{ session('status') }}</div>
        @endif

        <div class="st-giftgrid">
            <section class="st-panel st-giftbuy" id="buy" aria-labelledby="buy-title">
                <h2 id="buy-title">{{ __('Buy a gift card') }}</h2>

                <form method="post" action="{{ route('gift-cards.buy') }}" class="st-form" novalidate data-st-giftform>
                    @csrf

                    <fieldset class="st-giftfield">
                        <legend>{{ __('1. Amount') }}</legend>
                        <div class="st-giftamounts">
                            @foreach($amounts as $value)
                                <label class="st-giftamount">
                                    <input type="radio" name="amount" value="{{ $value }}" @checked((string) $oldAmount === (string) $value)>
                                    <span>${{ $value }}</span>
                                </label>
                            @endforeach
                            <label class="st-giftamount">
                                <input type="radio" name="amount" value="other" @checked($isOther)>
                                <span>{{ __('Other') }}</span>
                            </label>
                        </div>
                        <div class="st-giftother" data-st-gift-other>
                            <x-form-field name="custom_amount" label="Your amount in dollars" type="number" inputmode="numeric" min="{{ $min }}" max="{{ $max }}" step="1"
                                          :hint="__('From :min to :max, whole dollars.', ['min' => '$'.$min, 'max' => '$'.$max])" />
                        </div>
                        @error('amount')<p class="st-field__error">{{ $message }}</p>@enderror
                    </fieldset>

                    <fieldset class="st-giftfield">
                        <legend>{{ __('2. Who gets it?') }}</legend>
                        <label class="st-check st-check--block">
                            <input type="radio" name="send_to" value="recipient" @checked($sendTo === 'recipient')>
                            <span>{!! __('<strong>Send it to someone</strong> — we email the gift card straight to them') !!}</span>
                        </label>
                        <label class="st-check st-check--block">
                            <input type="radio" name="send_to" value="me" @checked($sendTo === 'me')>
                            <span>{!! __('<strong>Send it to me</strong> — to print it out or pass it on yourself') !!}</span>
                        </label>

                        <div data-st-gift-recipient>
                            <x-form-field name="recipient_name" label="Their name" autocomplete="off" hint="So the letter can greet them. You can leave it empty." />
                            <x-form-field name="recipient_email" label="Their email" type="email" autocomplete="off" required />
                        </div>
                    </fieldset>

                    <fieldset class="st-giftfield">
                        <legend>{{ __('3. A few words (optional)') }}</legend>
                        <x-form-field name="sender_name" label="From" :value="$user?->name" autocomplete="name" hint="Your name as it will appear in the letter." />
                        <div @class(['st-field', 'has-error' => $errors->has('message')])>
                            <label for="f-message">{{ __('Your message') }}</label>
                            <p class="st-field__hint" id="f-message-hint">{{ __('For example: “Happy birthday! Can\'t wait to see what you make.”') }}</p>
                            <textarea id="f-message" name="message" rows="4" maxlength="500" class="st-input st-textarea" aria-describedby="f-message-hint f-message-count">{{ old('message') }}</textarea>
                            <p class="st-field__hint st-giftcount" id="f-message-count" data-st-gift-count aria-live="polite"></p>
                            @error('message')<p class="st-field__error">{{ $message }}</p>@enderror
                        </div>
                    </fieldset>

                    @if(! $user)
                        <div class="st-giftguest">
                            <p>{{ __('To buy a gift card, please sign in — your receipt will be kept in your account.') }}</p>
                            <a href="{{ route('gift-cards.sign-in') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Sign in to buy') }}</a>
                            <a href="{{ route('gift-cards.sign-in', ['new' => 1]) }}" class="st-btn st-btn--ghost st-btn--wide st-btn--lg">{{ __('Create an account') }}</a>
                        </div>
                    @elseif(! $paymentsReady)
                        <button type="button" class="st-btn st-btn--dark st-btn--wide st-btn--lg" disabled aria-describedby="gift-soon">
                            <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i> {!! __('Pay :amount', ['amount' => '$<span data-st-gift-preview>'.e($previewAmount).'</span>']) !!}
                        </button>
                        <p class="st-summary__note" id="gift-soon">{{ __('Online payment is coming soon, so gift cards can not be bought just yet.') }}</p>
                    @else
                        <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">
                            <i class="ph ph-lock-simple" data-icon aria-hidden="true"></i> {!! __('Pay :amount', ['amount' => '$<span data-st-gift-preview>'.e($previewAmount).'</span>']) !!}
                        </button>
                        <p class="st-giftsmall">{{ __('The gift card is emailed as soon as the payment goes through.') }}</p>
                    @endif
                </form>
            </section>

            <aside class="st-giftside">
                <section class="st-panel" aria-labelledby="how-title">
                    <h2 id="how-title">{{ __('How it works') }}</h2>
                    <ol class="st-giftsteps">
                        <li>{{ __('You choose the amount and write a few words.') }}</li>
                        <li>{{ __('We email a gift card with a code.') }}</li>
                        <li>{{ __('They pick patterns and type the code in the cart. If the patterns cost more, they pay the difference; if less, the rest stays on the card.') }}</li>
                    </ol>
                </section>

                <section class="st-panel" id="balance" aria-labelledby="balance-title">
                    <h2 id="balance-title">{{ __('Check a balance') }}</h2>
                    @if(session('balance_status'))
                        <div class="st-notice" role="status">{{ session('balance_status') }}</div>
                    @endif
                    <form method="post" action="{{ route('gift-cards.balance') }}#balance" class="st-form" novalidate>
                        @csrf
                        <x-form-field name="code" label="Gift card code" bag="balance" placeholder="ABCD-EFGH-JKMN-PQRS" autocomplete="off" autocapitalize="characters" spellcheck="false" />
                        <button type="submit" class="st-btn st-btn--ghost st-btn--wide">{{ __('Check balance') }}</button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
@endsection
