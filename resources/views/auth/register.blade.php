@extends('layouts.app')

@section('title', __('Create an account') . ' — ' . config('shop.name'))

@section('content')
    <x-auth-card :title="__('Create an account')" :intro="($forCheckout ?? false) ? __('Almost done! Sign in or create an account so your patterns are always safe in My patterns.') : __('Keep all your patterns in one place and your saved list on every device.')">
        <form method="post" action="{{ route('register') }}" class="st-form" novalidate>
            @csrf
            <x-bot-trap />
            <x-form-field name="name" label="Your name" autocomplete="name" required autofocus />
            <x-form-field name="email" label="Email" type="email" autocomplete="email" hint="We send your pattern files and receipts here." required />
            <x-form-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters." required />
            <x-form-field name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />

            <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Create account') }}</button>
        </form>

        <x-slot:footer>
            {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
