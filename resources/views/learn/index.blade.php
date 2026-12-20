@extends('layouts.app')

@section('title', ($page?->meta_title ?: __('Learn to Sew')) . ' — ' . config('shop.name'))
@if($page?->meta_description)
    @section('meta_description', $page->meta_description)
@endif

@section('content')
    <section class="bss-home-learn bss-home-learn--page">
        <div class="bss-container">
            <div class="bss-home-learn__intro">
                <span class="bss-eyebrow bss-eyebrow--warm">{{ __('Learn to Sew · Free') }}</span>
                <h1 class="fr bss-section-title">{{ __('Start with the basics') }}</h1>
                <p>{{ __('Free, beginner-friendly guides. No account, no pressure — just clear steps and short videos.') }}</p>
            </div>
            <div class="bss-lesson-grid">
                @foreach($lessons as $lesson)
                    <x-lesson-card :lesson="$lesson" />
                @endforeach
            </div>
        </div>
    </section>
@endsection
