@props(['product'])

@php
    $mainImage = $product->mainImageMedia();
@endphp

<div class="bss-home-product">
    <a href="{{ route('shop.show', $product) }}" class="bss-home-product__image-wrap">
        <div class="bss-home-product__image">
            @if($mainImage)
                <img src="{{ $mainImage->url }}" alt="{{ $mainImage->alt ?? $product->name }}" loading="lazy">
            @endif
        </div>
        @if($product->skill_level)
            <span class="bss-home-product__level">{{ $product->skill_level }}</span>
        @endif
        <span class="bss-home-product__play" aria-hidden="true">
            <i data-lucide="play"></i>
        </span>
    </a>
    <div class="bss-home-product__body">
        @if($product->category)
            <div class="bss-home-product__category">{{ $product->category->name }}</div>
        @endif
        <a href="{{ route('shop.show', $product) }}" class="fr bss-home-product__name">{{ $product->name }}</a>
        <div class="bss-home-product__footer">
            <span class="bss-home-product__price">{{ $product->formattedPrice() }}</span>
            <a href="{{ route('shop.show', $product) }}" class="bss-home-product__buy">Buy Now</a>
        </div>
    </div>
</div>
