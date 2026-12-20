@props(['post'])

@php
    $image = $post->media->firstWhere('role', 'main');
@endphp

<a href="{{ route('blog.show', $post) }}" class="bss-blog-featured">
    <div class="bss-blog-featured__image">
        @if($image)
            <img src="{{ $image->url }}" alt="{{ $image->alt ?? $post->title }}" loading="lazy">
        @endif
    </div>
    <div class="bss-blog-featured__content">
        <div class="bss-blog-featured__tags">
            <span class="bss-blog-featured__tag bss-blog-featured__tag--featured">{{ __('Featured') }}</span>
            @if($post->category)
                <span class="bss-blog-featured__tag">{{ $post->category->name }}</span>
            @endif
        </div>
        <h2 class="fr bss-blog-featured__title">{{ $post->title }}</h2>
        @if($post->excerpt)
            <p class="bss-blog-featured__excerpt">{{ $post->excerpt }}</p>
        @endif
        <div class="bss-blog-featured__footer">
            <span class="bss-blog-featured__read">
                {{ __('Read article') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>
            </span>
            <span class="bss-blog-featured__meta">
                @if($post->published_at)
                    {{ $post->published_at->format('M j, Y') }} ·
                @endif
                {{ __($post->readTimeLabel()) }}
            </span>
        </div>
    </div>
</a>
