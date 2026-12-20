@extends('layouts.app')

@php($locale = app()->getLocale())
@section('title', \App\Services\Legal\LegalData::line('status_received', $locale) . ' — ' . config('shop.name'))

@section('content')
<div class="bss-container st-legal">
    <h1>{{ \App\Services\Legal\LegalData::line('status_received', $locale) }}</h1>
    <p>{{ __('Received on :date (UTC).', ['date' => $claim->received_at->copy()->utc()->format('Y-m-d H:i')]) }}
        {{ __('A copy has been sent to :email.', ['email' => $claim->email]) }}</p>
    <p><strong>
        @switch($claim->status)
            @case('refunded') {{ \App\Services\Legal\LegalData::line('status_refunded', $locale) }} @break
            @case('received') {{ \App\Services\Legal\LegalData::line('status_received', $locale) }} @break
            @default {{ \App\Services\Legal\LegalData::line('status_review', $locale) }}
        @endswitch
    </strong></p>
    @if($claim->status === 'refunded')
        <p>{{ __('The refund has been sent to your original payment method. It can take a few days to appear.') }}</p>
    @elseif($claim->status !== 'received')
        <p>{{ __('We will look into it and reply by email.') }}</p>
    @endif
    @auth
        <p><a href="{{ route('account.index') }}">{{ __('← All my patterns') }}</a></p>
    @endauth
</div>
@endsection
