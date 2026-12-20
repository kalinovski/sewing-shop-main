{{-- Home section: two rows; the last place is a «See all N» tile. Up to 9 cards, CSS hides the extra ones on narrower screens (9 / 7 / 5 for 5 / 4 / 3 columns). --}}
<div class="st-grid st-grid--4 st-home__grid">
    @foreach($products as $product)
        <x-product-card :product="$product" />
    @endforeach

    @if($seeAllUrl)
        <a href="{{ $seeAllUrl }}" class="st-seeall-tile">
            <span>{{ __($seeAllLabel) }}</span>
            <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i>
        </a>
    @endif
</div>
