@extends('layouts.app')

@section('title', $post->title . ' — ' . config('shop.name'))

@php
    $extra = \App\Support\Locales::translateTree(config("pages.blog_posts.{$post->code}", []));
    $image = $post->media->firstWhere('role', 'main');
@endphp

@section('content')
    <article class="bss-container bss-blog-article">
        <x-breadcrumbs :items="[
            ['label' => __('Blog'), 'url' => route('blog.index')],
            ['label' => $post->title],
        ]" />

        <div class="bss-blog-article__tags">
            @if($post->category)
                <span class="bss-blog-card__tag">{{ $post->category->name }}</span>
            @endif
        </div>

        <h1 class="fr bss-blog-article__title">{{ $post->title }}</h1>

        <div class="bss-blog-article__meta-bar">
            <div class="bss-blog-article__author">
                <div class="bss-blog-article__author-avatar">BSS</div>
                <div>
                    <div class="bss-blog-article__author-name">{{ __('Beginner Sewing Studio') }}</div>
                    <div class="bss-blog-article__meta">
                        @if($post->published_at)
                            {{ $post->published_at->format('M j, Y') }} ·
                        @endif
                        {{ __($post->readTimeLabel()) }}
                    </div>
                </div>
            </div>
            <div class="bss-blog-article__share">
                <span>{{ __('Share') }}</span>
                <button type="button" aria-label="{{ __('Share on Pinterest') }}"><i class="ph ph-pinterest-logo" data-icon aria-hidden="true"></i></button>
                <button type="button" aria-label="{{ __('Share link') }}"><i class="ph ph-link" data-icon aria-hidden="true"></i></button>
            </div>
        </div>

        @if($image)
            <div class="bss-blog-article__image">
                <img src="{{ $image->url }}" alt="{{ $image->alt ?? $post->title }}">
            </div>
        @endif

        <div class="bss-prose">
            @if(!empty($extra['dek']))
                <p class="bss-blog-article__dek">{{ $extra['dek'] }}</p>
            @elseif($post->excerpt)
                <p class="bss-blog-article__dek">{{ $post->excerpt }}</p>
            @endif

            @if(!empty($extra['intro']))
                <p>{{ $extra['intro'] }}</p>
            @elseif($post->body)
                {!! nl2br(e($post->body)) !!}
            @endif

            @if(!empty($extra['materials']))
                <h2>{{ __('What you\'ll need') }}</h2>
                <ul class="bss-checklist">
                    @foreach($extra['materials'] as $item)
                        <li><i class="ph ph-check" data-icon aria-hidden="true"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            @endif

            @if(!empty($extra['steps']))
                <h2>{{ __('Step by step') }}</h2>
                <ol class="bss-steps-list">
                    @foreach($extra['steps'] as $i => $step)
                        <li class="bss-step-item">
                            <div class="bss-step-item__num">{{ $i + 1 }}</div>
                            <div>
                                <div class="fr bss-step-item__title">{{ $step['title'] }}</div>
                                <p>{{ $step['text'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        @if(!empty($extra['pattern_pitch']) && $relatedProduct)
            <div class="bss-blog-pattern-cta">
                <div>
                    <div class="bss-blog-pattern-cta__label">{{ __('Ready for the full pattern?') }}</div>
                    <p>{{ $extra['pattern_pitch'] }}</p>
                </div>
                <a href="{{ route('shop.show', $relatedProduct) }}" class="bss-blog-pattern-cta__btn">
                    {{ __('View :name', ['name' => $relatedProduct->name]) }}
                    <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>
                </a>
            </div>
        @endif
    </article>

    @if($relatedPosts->isNotEmpty())
        <section class="bss-container bss-related bss-related--blog">
            <div class="bss-related__head">
                <h2 class="fr">{{ __('More from the blog') }}</h2>
                <a href="{{ route('blog.index') }}">{{ __('View all') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
            </div>
            <div class="bss-blog-grid">
                @foreach($relatedPosts as $related)
                    <x-blog-post-card :post="$related" :show-excerpt="true" />
                @endforeach
            </div>
        </section>
    @endif

    <section class="bss-container bss-blog-newsletter bss-blog-newsletter--article">
        <div class="bss-blog-newsletter__inner">
            <div>
                <h2 class="fr bss-blog-newsletter__title">{{ __('Never miss a tutorial') }}</h2>
                <p>{{ __('New beginner-friendly posts every week, plus a free pattern when you join.') }}</p>
            </div>
            <x-newsletter-form source="article" form-class="bss-blog-newsletter__form" button-class="bss-blog-newsletter__submit" :placeholder="__('your@email.com')" />
        </div>
    </section>
@endsection
