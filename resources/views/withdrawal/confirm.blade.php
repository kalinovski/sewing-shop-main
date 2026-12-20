@extends('layouts.app')

@php
    use App\Services\Legal\LegalData;
    $locale = app()->getLocale();
    $isWithdrawal = $state['kind'] === 'withdrawal';
@endphp

@section('title', LegalData::line($isWithdrawal ? 'confirm_withdrawal' : 'report_problem', $locale) . ' — ' . config('shop.name'))

@section('content')
<div class="bss-container st-legal">
    <h1>{{ LegalData::line($isWithdrawal ? 'confirm_withdrawal' : 'report_problem', $locale) }}</h1>
    <p>{{ __('Order :number', ['number' => $order->number]) }} · {{ $state['name'] }} · {{ $state['email'] }}</p>

    <form method="post" action="{{ route('withdrawal.store') }}" class="st-form" data-st-withdraw-sum>
        @csrf
        @error('items')<p class="st-field__error">{{ $message }}</p>@enderror
        <fieldset class="st-withdrawlines">
            <legend>{{ __('Patterns') }}</legend>
            @foreach($lines as $line)
                @php($auto = in_array($line->id, $eligible, true))
                <label class="st-check st-check--block">
                    <input type="checkbox" name="items[]" value="{{ $line->id }}" data-amount="{{ $line->chargedTotal() }}"
                        @checked(in_array($line->id, old('items', $state['items'] ?? []), true) || in_array((string) $line->id, (array) old('items', []), true))>
                    <span>
                        <strong>{{ $line->product_name }}</strong> — ${{ number_format($line->chargedTotal(), 2) }}
                        <small>({{ __('Item :id', ['id' => $order->number.'-'.$line->id]) }})</small><br>
                        @if($isWithdrawal)
                            <small>{{ $auto ? __('Not downloaded yet: refunded automatically.') : __('Download already started: we will review your request and reply by email.') }}</small>
                        @endif
                    </span>
                </label>
            @endforeach
        </fieldset>
        @if($isWithdrawal)
            <p class="st-withdrawsum">{{ __('Amount') }}: <strong data-st-withdraw-total>$0.00</strong></p>
        @endif
        <label class="st-field">
            <span class="st-field__label">{{ __('What happened? (optional)') }}</span>
            <select name="reason">
                <option value="">{{ __('No reason needed') }}</option>
                @foreach($reasons as $key => $label)
                    <option value="{{ $key }}" @selected(old('reason', $state['reason'] ?? null) === $key)>{{ __($label) }}</option>
                @endforeach
            </select>
        </label>
        <label class="st-field">
            <span class="st-field__label">{{ __('Message (optional)') }}</span>
            <textarea name="details" rows="3" maxlength="3000">{{ old('details', $state['details'] ?? '') }}</textarea>
        </label>
        <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ LegalData::line($isWithdrawal ? 'confirm_withdrawal' : 'report_problem', $locale) }}</button>
    </form>
</div>
@endsection
