@extends('layouts.app')

@section('title', __('Reset your password') . ' — ' . config('shop.name'))

@section('content')
    <x-auth-card :title="__('Forgot your password?')" :intro="__('Enter the email you signed up with and we\'ll send you a link to choose a new password.')">
        <form method="post" action="{{ route('password.email') }}" class="st-form" novalidate>
            @csrf
            <x-bot-trap />
            <x-form-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
            <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Send reset link') }}</button>
        </form>

        <x-slot:footer>
            {{ __('Remembered it?') }} <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
