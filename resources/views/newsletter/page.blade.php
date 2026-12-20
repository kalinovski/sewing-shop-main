@extends('layouts.app')

@php
    $titles = [
        'confirmed' => __('You are on the list!'),
        'resubscribed' => __('Welcome back!'),
        'ask' => __('Unsubscribe from the newsletter?'),
        'unsubscribed' => __('You are unsubscribed'),
        'invalid' => __('This link does not work'),
    ];
    $icons = ['confirmed' => 'confetti', 'resubscribed' => 'heart', 'ask' => 'envelope-simple', 'unsubscribed' => 'x-circle', 'invalid' => 'link-break'];
@endphp

@section('title', $titles[$state] . ' — ' . config('shop.name'))

@push('styles')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <x-auth-card :title="$titles[$state]">
        <div class="st-verify">
            <span class="st-verify__icon" aria-hidden="true"><i class="ph ph-{{ $icons[$state] }}" data-icon></i></span>

            @switch($state)
                @case('confirmed')
                    <p class="st-verify__lead">{!! __('Thank you for confirming :email', ['email' => '<strong class="st-verify__email">'.e($subscriber->email).'</strong>']) !!}</p>
                    <p>{{ __('We have just sent you a welcome letter. Your free pattern is waiting for you here:') }}</p>
                    @break
                @case('resubscribed')
                    <p class="st-verify__lead">{!! __('We will write to :email again.', ['email' => '<strong class="st-verify__email">'.e($subscriber->email).'</strong>']) !!}</p>
                    @break
                @case('ask')
                    <p class="st-verify__lead">{!! __('We will stop sending the newsletter to :email.', ['email' => '<strong class="st-verify__email">'.e($subscriber->email).'</strong>']) !!}</p>
                    <p class="st-verify__muted">{{ __('Letters about your orders will still arrive.') }}</p>
                    @break
                @case('unsubscribed')
                    <p class="st-verify__lead">{!! __('We will not send the newsletter to :email any more.', ['email' => '<strong class="st-verify__email">'.e($subscriber->email).'</strong>']) !!}</p>
                    <p class="st-verify__muted">{{ __('Sorry to see you go. If you pressed it by mistake, you can come back with one click.') }}</p>
                    @break
                @default
                    <p class="st-verify__lead">{{ __('The link may be incomplete or out of date.') }}</p>
                    <p>{{ __('You can sign up again at the bottom of any page — it takes a few seconds.') }}</p>
            @endswitch
        </div>

        @switch($state)
            @case('confirmed')
                <a href="{{ route('free-patterns.index') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Get my free pattern') }}</a>
                @break
            @case('ask')
                <form method="post" action="{{ route('newsletter.unsubscribe', $subscriber->token) }}">
                    @csrf
                    <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Yes, unsubscribe me') }}</button>
                </form>
                <a href="{{ route('home') }}" class="st-btn st-btn--ghost st-btn--wide st-btn--lg st-newsback">{{ __('No, keep my subscription') }}</a>
                @break
            @case('unsubscribed')
                <form method="post" action="{{ route('newsletter.resubscribe', $subscriber->token) }}">
                    @csrf
                    <button type="submit" class="st-btn st-btn--ghost st-btn--wide st-btn--lg">{{ __('Subscribe me again') }}</button>
                </form>
                <a href="{{ route('home') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg st-newsback">{{ __('Go to the shop') }}</a>
                @break
            @default
                <a href="{{ route('home') }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Go to the shop') }}</a>
        @endswitch
    </x-auth-card>
@endsection
