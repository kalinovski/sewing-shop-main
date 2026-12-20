@extends('layouts.app')

@section('title', __('Blog') . ' — ' . config('shop.name'))

@section('content')
    <section class="bss-blog-page-hero bss-container">
        <span class="bss-eyebrow">{{ __('The Journal') }}</span>
        <h1 class="fr bss-blog-page-hero__title">{{ __('Ideas, guides & inspiration') }}</h1>
        <p class="bss-blog-page-hero__lead">{{ __('Beginner-friendly tutorials, fabric advice, and gentle inspiration for your next make.') }}</p>
    </section>

    @if($featuredPost)
        <section class="bss-container bss-blog-featured-wrap">
            <x-blog-featured-post :post="$featuredPost" />
        </section>
    @endif

    <section class="bss-container bss-blog-filters">
        <div class="bss-blog-filters__pills">
            @foreach(config('pages.blog_categories') as $cat)
                <a
                    href="{{ route('blog.index', $cat['key'] === 'all' ? [] : ['category' => $cat['key']]) }}"
                    class="bss-blog-pill {{ $activeCategory === $cat['key'] ? 'bss-blog-pill--active' : '' }}"
                >{{ __($cat['label']) }}</a>
            @endforeach
        </div>

        @if($posts->isNotEmpty())
            <div class="bss-blog-grid bss-blog-grid--page">
                @foreach($posts as $post)
                    <x-blog-post-card :post="$post" :show-excerpt="true" />
                @endforeach
            </div>
        @else
            <p class="bss-empty">{{ __('No posts in this category yet.') }}</p>
        @endif
    </section>

    <section class="bss-container bss-blog-newsletter">
        <div class="bss-blog-newsletter__inner">
            <div>
                <h2 class="fr bss-blog-newsletter__title">{{ __('Never miss a tutorial') }}</h2>
                <p>{{ __('New beginner-friendly posts every week, plus a free pattern when you join.') }}</p>
            </div>
            <x-newsletter-form source="blog" form-class="bss-blog-newsletter__form" button-class="bss-blog-newsletter__submit" :placeholder="__('your@email.com')" />
        </div>
    </section>
@endsection
