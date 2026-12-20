@extends('layouts.app')

@section('title', \App\Services\Legal\LegalData::line($kind === 'problem' ? 'report_problem' : 'withdraw', app()->getLocale()) . ' — ' . config('shop.name'))

@section('content')
<div class="bss-container st-legal">
    <h1>{{ \App\Services\Legal\LegalData::line($kind === 'problem' ? 'report_problem' : 'withdraw', app()->getLocale()) }}</h1>
    @if(\App\Services\Legal\LegalData::ready())
        <p><a href="{{ route('legal.terms') }}#refunds">{{ \App\Services\Legal\LegalData::line('refund_link', app()->getLocale()) }}</a></p>
    @endif
    @include('withdrawal._form', ['kind' => $kind, 'prefill' => $prefill])
</div>
@endsection
