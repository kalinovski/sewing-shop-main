@extends('layouts.app')

@section('title', __('Choose a new password') . ' — ' . config('shop.name'))

@section('content')
    <x-auth-card :title="__('Choose a new password')">
        <form method="post" action="{{ route('password.update') }}" class="st-form" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form-field name="email" label="Email" type="email" :value="$email" autocomplete="email" required />
            <x-form-field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters." required autofocus />
            <x-form-field name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
            <button type="submit" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Save new password') }}</button>
        </form>
    </x-auth-card>
@endsection
