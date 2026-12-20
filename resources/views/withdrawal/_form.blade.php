{{-- Step 1 of a withdrawal notice or problem report: who, which order, how to send the copy. --}}
@php
    use App\Services\Legal\LegalData;
    $kind = $kind ?? 'withdrawal';
    $buttonLang = $buttonLang ?? app()->getLocale();
@endphp
<form method="post" action="{{ route('withdrawal.submit') }}" class="st-form st-withdrawform" novalidate>
    @csrf
    <x-bot-trap />
    <fieldset class="st-withdrawform__kind">
        <legend class="st-visually-hidden">{{ __('What do you want to do?') }}</legend>
        <label class="st-check"><input type="radio" name="kind" value="withdrawal" @checked(old('kind', $kind) === 'withdrawal')> <span>{{ __('Withdraw from the contract (cancel a pattern)') }}</span></label>
        <label class="st-check"><input type="radio" name="kind" value="problem" @checked(old('kind', $kind) === 'problem')> <span>{{ __('Report a problem with a pattern') }}</span></label>
    </fieldset>
    <x-form-field name="name" label="Your name" :value="old('name', $prefill['name'] ?? '')" autocomplete="name" required />
    <x-form-field name="order" label="Order number" :value="old('order', $prefill['order'] ?? '')" hint="For example SP100123. You find it in the order email." />
    <x-form-field name="email" label="Email used for the order" type="email" :value="old('email', $prefill['email'] ?? '')" autocomplete="email" hint="We send the copy of your notice here." required />
    <label class="st-field">
        <span class="st-field__label">{{ __('What happened? (optional)') }}</span>
        <select name="reason">
            <option value="">{{ __('No reason needed') }}</option>
            @foreach(\App\Notifications\ClaimReceived::reasons() as $key => $label)
                <option value="{{ $key }}" @selected(old('reason') === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
    </label>
    <label class="st-field">
        <span class="st-field__label">{{ __('Message (optional)') }}</span>
        <textarea name="details" rows="3" maxlength="3000">{{ old('details') }}</textarea>
    </label>
    <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Continue') }}</button>
    <p class="st-withdrawform__note">{{ __('Next you choose the patterns and see the amount before you confirm. A reason is not required.') }}</p>
</form>
