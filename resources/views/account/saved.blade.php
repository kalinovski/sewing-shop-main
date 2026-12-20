@extends('account.layout')

@section('title', __('Saved patterns') . ' — ' . config('shop.name'))

@section('account')
    @if($products->isEmpty())
        <div class="st-account__empty">
            <i class="ph ph-heart" data-icon aria-hidden="true"></i>
            <h2>{{ __('Nothing saved yet') }}</h2>
            <p>{{ __('Tap the heart on any pattern to keep it here. Your list is kept in your account, so you\'ll see it on your phone and computer.') }}</p>
            <a href="{{ route('home') }}" class="st-btn st-btn--dark st-btn--lg">{{ __('Browse patterns') }}</a>
        </div>
    @else
        <p class="st-account__count">{{ $products->count() === 1 ? __(':count pattern saved', ['count' => $products->count()]) : __(':count patterns saved', ['count' => $products->count()]) }}</p>
        <div class="st-grid st-grid--4" data-st-saved-grid>
            @foreach($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
@endsection
