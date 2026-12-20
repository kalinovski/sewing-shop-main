@extends('layouts.app')

@section('title', __('Saved patterns') . ' — ' . config('shop.name'))

@section('content')
    <div class="st-wrap">

        <header class="st-pagehead st-pagehead--tight">
            <h1>{{ __('Saved patterns') }}</h1>
            <p>{{ __('Tap the heart on any pattern to keep it here. Your list is saved on this device.') }}</p>
        </header>

        <div class="st-grid st-grid--4" data-st-wishlist-list></div>

        <div class="st-empty" data-st-wishlist-empty hidden>
            <p>{{ __('You haven\'t saved any patterns yet.') }}</p>
            <a href="{{ route('home') }}" class="st-btn st-btn--dark">{{ __('Browse patterns') }}</a>
        </div>
    </div>
@endsection
