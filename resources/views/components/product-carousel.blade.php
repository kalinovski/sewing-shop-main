@props([
    'products',
    'label' => 'Patterns',
    'seeAllUrl' => null,
    'seeAllLabel' => 'See all',
])

{{-- Three cards per view on desktop, round arrows on the sides, dots below. --}}
<div class="st-carousel" data-st-carousel>
    <button type="button" class="st-carousel__arrow st-carousel__arrow--prev" data-st-prev aria-label="{{ __('Previous patterns') }}">
        <i class="ph ph-caret-left" data-icon aria-hidden="true"></i>
    </button>

    <div class="st-carousel__viewport" data-st-viewport tabindex="0" role="region" aria-label="{{ __($label) }}">
        <div class="st-carousel__track">
            @foreach($products as $product)
                <div class="st-carousel__slide">
                    <x-product-card :product="$product" />
                </div>
            @endforeach

            @if($seeAllUrl)
                <div class="st-carousel__slide">
                    <a href="{{ $seeAllUrl }}" class="st-seeall-tile">
                        <span>{{ __($seeAllLabel) }}</span>
                        <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>

    <button type="button" class="st-carousel__arrow st-carousel__arrow--next" data-st-next aria-label="{{ __('Next patterns') }}">
        <i class="ph ph-caret-right" data-icon aria-hidden="true"></i>
    </button>

    <div class="st-carousel__dots" data-st-dots aria-hidden="true"></div>
</div>
