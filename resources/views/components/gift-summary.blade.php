@props(['total', 'gift'])
@php
    $card = $gift['card'];
    $applied = $gift['applied'];
    $codeError = $errors->giftcard->first('code');
@endphp

{{-- Totals with an optional gift card: subtotal, minus the card, what is left to pay. --}}
<div class="st-giftsum">
    @if($card)
        <div class="st-giftsum__row"><span>{{ __('Patterns') }}</span><span>${{ number_format($total, 2) }}</span></div>

        <div @class(['st-giftsum__card', 'is-problem' => $gift['problem']])>
            <div class="st-giftsum__cardhead">
                <i class="ph ph-gift" data-icon aria-hidden="true"></i>
                <div>
                    <strong>{{ __('Gift card') }}</strong>
                    <span class="st-giftsum__code">{{ $card->maskedCode() }}</span>
                </div>
                @if(! $gift['problem'])
                    <span class="st-giftsum__minus">−${{ number_format($applied, 2) }}</span>
                @endif
            </div>
            @if($gift['problem'])
                <p class="st-giftsum__note">{{ __($gift['problem']) }}</p>
            @else
                <p class="st-giftsum__note">
                    @php($left = round((float) $card->balance - $applied, 2))
                    @if($left > 0)
                        {{ __(':amount will stay on the card for next time.', ['amount' => '$'.number_format($left, 2)]) }}
                    @else
                        {{ __('The whole card is used for this order.') }}
                    @endif
                </p>
            @endif
            <form method="post" action="{{ route('cart.gift-card.remove') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="st-linkbtn">{{ __('Remove gift card') }}</button>
            </form>
        </div>
    @endif

    <div class="st-total">
        <span>{{ $card && ! $gift['problem'] ? __('To pay') : __('Total') }}</span>
        <strong>${{ number_format($gift['due'], 2) }}</strong>
    </div>

    @unless($card && ! $gift['problem'])
        <details class="st-giftsum__apply" @if($codeError || old('code')) open @endif>
            <summary><i class="ph ph-gift" data-icon aria-hidden="true"></i> {{ __('Have a gift card?') }}</summary>
            <form method="post" action="{{ route('cart.gift-card.apply') }}" class="st-giftsum__form" novalidate>
                @csrf
                <label for="gift-code">{{ __('Gift card code') }}</label>
                <div class="st-giftsum__field">
                    <input id="gift-code" name="code" type="text" value="{{ old('code') }}" placeholder="ABCD-EFGH-JKMN-PQRS"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40"
                           @if($codeError) aria-invalid="true" aria-describedby="gift-code-error" @endif>
                    <button type="submit" class="st-btn st-btn--dark">{{ __('Use') }}</button>
                </div>
                @if($codeError)
                    <p class="st-field__error" id="gift-code-error">{{ __($codeError) }}</p>
                @endif
            </form>
        </details>
    @endunless
</div>
