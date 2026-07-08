@props(['product'])

@php
    $mainImage = $product->mainImageMedia();
    $displayCategory = $product->primaryCategory();
@endphp

<a href="{{ route('shop.show', $product) }}" class="bss-product-card">
    <div class="bss-product-card__image">
        @if($mainImage)
            <img src="{{ $mainImage->url }}" alt="{{ $mainImage->alt ?? $product->name }}" loading="lazy">
        @endif
        @if($product->is_free)
            <span class="bss-product-card__badge">Free</span>
        @endif
    </div>
    @if($displayCategory)
        <div class="bss-product-card__category">{{ $displayCategory->name }}</div>
    @endif
    <div class="fr bss-product-card__name">{{ $product->name }}</div>
    <div class="bss-product-card__meta">
        <span class="bss-product-card__price">{{ $product->formattedPrice() }}</span>
        @if($product->skill_level)
            <span class="bss-product-card__level">{{ $product->skillLevelLabel() }}</span>
        @endif
    </div>
</a>
