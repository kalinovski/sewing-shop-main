@extends('layouts.app')

@section('title', __('Check your email') . ' — ' . config('shop.name'))

@section('content')
    @php($user = auth()->user())
    <x-auth-card :title="__('Check your email')">
        <div class="st-verify">
            <span class="st-verify__icon" aria-hidden="true"><i class="ph ph-envelope-simple-open" data-icon></i></span>
            <p class="st-verify__lead">
                {{ __('We have sent a letter to') }}<br>
                <strong class="st-verify__email">{{ $user->email }}</strong>
            </p>
            <p>{!! __('Open it and press the green button <strong>“Confirm my email”</strong>. That\'s all.') !!}</p>
            <p class="st-verify__muted">{{ __('Your account already works — you can look around and buy patterns while you wait.') }}</p>
        </div>

        <a href="{{ $continueUrl }}" class="st-btn st-btn--dark st-btn--wide st-btn--lg">{{ __('Continue') }}</a>

        <div class="st-verify__help">
            <h2>{{ __('No letter?') }}</h2>
            <ul>
                <li>{{ __('Wait a minute or two — sometimes it is slow.') }}</li>
                <li>{!! __('Look in the <strong>Spam</strong> or <strong>Promotions</strong> folder.') !!}</li>
                <li>{{ __('Check the address above is spelled right.') }}</li>
            </ul>

            <form method="post" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="st-btn st-btn--ghost st-btn--wide st-btn--lg">
                    <i class="ph ph-paper-plane-tilt" data-icon aria-hidden="true"></i> {{ __('Send the email again') }}
                </button>
            </form>

            <details class="st-verify__change" @if($errors->changeEmail->any()) open @endif>
                <summary>{{ __('The address is wrong — change it') }}</summary>
                <form method="post" action="{{ route('verification.change') }}" class="st-form" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form-field name="email" label="Correct email" type="email" autocomplete="email" bag="changeEmail" id="f-new-email" :value="$user->email" required />
                    <button type="submit" class="st-btn st-btn--dark st-btn--wide">{{ __('Save and send the email') }}</button>
                </form>
            </details>
        </div>
    </x-auth-card>
@endsection
