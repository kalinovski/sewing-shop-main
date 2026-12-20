@props(['product'])

@php
    $mainImage = $product->mainImageMedia();
    $url = route('shop.show', $product);
    $isBundle = $product->is_bundle || $product->categories->contains('code', 'bundles');
    // What it is for and its style say most about a pattern; languages and closures are for the filters.
    $cardTags = $product->relationLoaded('tags')
        ? $product->tags->filter(fn ($t) => in_array($t->group, ['purpose', 'style'], true))
            ->sortBy(fn ($t) => $t->group === 'purpose' ? 0 : 1)->take(2)
        : collect();
@endphp

<article class="st-card" data-product-id="{{ $product->id }}">
    <div class="st-card__media">
        <a href="{{ $url }}" class="st-card__img" tabindex="-1" aria-hidden="true">
            @if($mainImage)
                <img src="{{ $mainImage->card_url }}" alt="" loading="lazy" decoding="async">
            @endif
        </a>

        <div class="st-card__labels">
            @if($product->isBestseller())
                <span class="st-label st-label--best"><i class="ph ph-trophy" aria-hidden="true"></i>{{ __('Bestseller') }}</span>
            @endif
            @if($isBundle)
                <span class="st-label st-label--soft"><i class="ph ph-package" aria-hidden="true"></i>{{ __('Bundle') }}</span>
            @endif
            @if($product->hasDiscount())
                <span class="st-label st-label--sale"><i class="ph ph-percent" aria-hidden="true"></i>{{ __('Sale') }}</span>
            @endif
        </div>

        <button type="button" class="st-wish" data-st-wish="{{ $product->id }}" aria-pressed="false" aria-label="{{ __('Save :name', ['name' => $product->displayName()]) }}">
            <i class="ph ph-heart" data-icon aria-hidden="true"></i>
        </button>
    </div>

    <div class="st-card__body">
        <h3 class="st-card__name"><a href="{{ $url }}">{{ $product->displayName() }}</a></h3>

        <div class="st-card__meta">
            @if($product->hasPrice())
                <span class="st-card__price">
                    {{ $product->formattedPrice() }}
                    @if($product->hasDiscount())
                        <s>{{ $product->formattedComparePrice() }}</s>
                    @endif
                </span>
            @endif
            @if($product->skill_level)
                <span class="st-card__level">{{ __($product->skillLevelLabel()) }}</span>
            @endif
        </div>

        @if($cardTags->isNotEmpty())
            <div class="st-card__tags">
                @foreach($cardTags as $tag)
                    <a href="{{ \App\Services\Catalog\CatalogFilters::tagUrl($tag) }}">{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif
    </div>
</article>
