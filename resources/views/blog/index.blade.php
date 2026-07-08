@extends('layouts.app')

@section('title', 'Blog — ' . config('shop.name'))

@section('content')
    <section class="bss-blog-page-hero bss-container">
        <span class="bss-eyebrow">The Journal</span>
        <h1 class="fr bss-blog-page-hero__title">Ideas, guides & inspiration</h1>
        <p class="bss-blog-page-hero__lead">Beginner-friendly tutorials, fabric advice, and gentle inspiration for your next make.</p>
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
                >{{ $cat['label'] }}</a>
            @endforeach
        </div>

        @if($posts->isNotEmpty())
            <div class="bss-blog-grid bss-blog-grid--page">
                @foreach($posts as $post)
                    <x-blog-post-card :post="$post" :show-excerpt="true" />
                @endforeach
            </div>
            <div class="bss-blog-load-more">
                <button type="button" class="bss-blog-load-more__btn">Load more articles</button>
            </div>
        @else
            <p class="bss-empty">No posts in this category yet.</p>
        @endif
    </section>

    <section class="bss-container bss-blog-newsletter">
        <div class="bss-blog-newsletter__inner">
            <div>
                <h2 class="fr bss-blog-newsletter__title">Never miss a tutorial</h2>
                <p>New beginner-friendly posts every week, plus a free pattern when you join.</p>
            </div>
            <form action="#" method="post" class="bss-blog-newsletter__form">
                @csrf
                <input type="email" name="email" placeholder="your@email.com" required>
                <a href="{{ route('free-patterns.index') }}" class="bss-blog-newsletter__submit">Subscribe</a>
            </form>
        </div>
    </section>
@endsection
