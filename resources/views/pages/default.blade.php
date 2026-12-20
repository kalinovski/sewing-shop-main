@extends('layouts.app')

@section('title', ($page->meta_title ?: $page->title) . ' — ' . config('shop.name'))
@if($page->meta_description ?: $page->excerpt)
    @section('meta_description', $page->meta_description ?: $page->excerpt)
@endif

@section('content')
    <article class="bss-container bss-blog-article">
        <h1 class="fr bss-blog-article__title">{{ $page->title }}</h1>
        <div class="bss-prose">
            @if($page->excerpt)
                <p class="bss-blog-article__dek">{{ $page->excerpt }}</p>
            @endif
            {{-- Body is written in the admin's rich text editor (admins only). --}}
            {!! $page->body !!}
        </div>
    </article>
@endsection
