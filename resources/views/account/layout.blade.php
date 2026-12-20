@extends('layouts.app')

@section('content')
    <div class="st-wrap">
        <header class="st-account__head">
            <div>
                <h1>{{ __('Hello, :name', ['name' => auth()->user()->name]) }}</h1>
                <p>{{ auth()->user()->email }}</p>
            </div>
            <form method="post" action="{{ route('logout') }}" data-st-logout>
                @csrf
                <button type="submit" class="st-btn st-btn--ghost">
                    <i class="ph ph-sign-out" data-icon aria-hidden="true"></i> {{ __('Sign out') }}
                </button>
            </form>
        </header>

        <nav class="st-account__tabs" aria-label="{{ __('My account') }}">
            <a href="{{ route('account.index') }}" @class(['is-active' => $accountTab === 'patterns']) @if($accountTab === 'patterns') aria-current="page" @endif>
                <i class="ph ph-file-arrow-down" data-icon aria-hidden="true"></i> {{ __('My patterns') }}
            </a>
            <a href="{{ route('account.saved') }}" @class(['is-active' => $accountTab === 'saved']) @if($accountTab === 'saved') aria-current="page" @endif>
                <i class="ph ph-heart" data-icon aria-hidden="true"></i> {{ __('Saved') }}
            </a>
            <a href="{{ route('account.settings') }}" @class(['is-active' => $accountTab === 'settings']) @if($accountTab === 'settings') aria-current="page" @endif>
                <i class="ph ph-gear-six" data-icon aria-hidden="true"></i> {{ __('Settings') }}
            </a>
        </nav>

        @if(session('status'))
            <div class="st-notice" role="status">{{ session('status') }}</div>
        @endif

        @unless(auth()->user()->hasVerifiedEmail())
            <div class="st-verifybar" role="note">
                <i class="ph ph-warning-circle" data-icon aria-hidden="true"></i>
                <p>
                    <strong>{{ __('Please confirm your email.') }}</strong>
                    {!! __('We sent a letter to :email — press the button in it.', ['email' => '<strong>'.e(auth()->user()->email).'</strong>']) !!}
                </p>
                <a href="{{ route('verification.notice') }}" class="st-btn st-btn--dark">{{ __('No letter? Help') }}</a>
            </div>
        @endunless

        @yield('account')
    </div>
@endsection
