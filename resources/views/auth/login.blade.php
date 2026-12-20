@extends('layouts.app')

@section('title', __('Sign in') . ' — ' . config('shop.name'))

@section('content')
    <x-auth-card :title="__('Sign in')" :intro="($forCheckout ?? false) ? __('Almost done! Sign in or create an account so your patterns are always safe in My patterns.') : __('Welcome back! Sign in to see your patterns and saved list.')">
        <form method="post" action="{{ route('login') }}" class="st-form" novalidate>
            @csrf
            <x-form-field name="email" label="Email" type="email" autocomplete="email" required autofocus />
            <x-form-field name="password" label="Password" type="password" autocomplete="current-password" required />

            <div class="st-form__row">
                <label class="st-check">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember', true))>
                    <span>{{ __('Keep me signed in') }}</span>
                </label>
                <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            </div>

            <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Sign in') }}</button>
        </form>

        <x-slot:footer>
            {{ __('New here?') }} <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
