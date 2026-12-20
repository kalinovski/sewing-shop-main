@props(['post', 'showExcerpt' => false])

@php
    $image = $post->media->firstWhere('role', 'main');
@endphp

<a href="{{ route('blog.show', $post) }}" class="bss-blog-card">
    <div class="bss-blog-card__image">
        @if($image)
            <img src="{{ $image->url }}" alt="{{ $image->alt ?? $post->title }}" loading="lazy">
        @endif
    </div>
    @if($post->category)
        <div class="bss-blog-card__tag">{{ $post->category->name }}</div>
    @endif
    <div class="fr bss-blog-card__title">{{ $post->title }}</div>
    @if($showExcerpt && $post->excerpt)
        <p class="bss-blog-card__excerpt">{{ $post->excerpt }}</p>
    @endif
    <div class="bss-blog-card__read">{{ __($post->readTimeLabel()) }}</div>
</a>
