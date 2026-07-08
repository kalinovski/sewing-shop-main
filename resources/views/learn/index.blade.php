@extends('layouts.app')

@section('title', 'Learn to Sew — ' . config('shop.name'))

@section('content')
    <section class="bss-home-learn bss-home-learn--page">
        <div class="bss-container">
            <div class="bss-home-learn__intro">
                <span class="bss-eyebrow bss-eyebrow--warm">Learn to Sew · Free</span>
                <h1 class="fr bss-section-title">Start with the basics</h1>
                <p>Free, beginner-friendly guides. No account, no pressure — just clear steps and short videos.</p>
            </div>
            <div class="bss-lesson-grid">
                @foreach($lessons as $lesson)
                    <x-lesson-card :lesson="$lesson" />
                @endforeach
            </div>
        </div>
    </section>
@endsection
