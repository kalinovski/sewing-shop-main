@props([
    'averageRating' => 4.9,
    'totalReviews' => 1300,
    'distribution' => [],
])

<div class="bss-rating-panel">
    <div class="bss-rating-panel__score-col">
        <div class="fr bss-rating-panel__value">{{ number_format((float) $averageRating, 1) }}</div>
        <div class="bss-rating-panel__stars" aria-hidden="true">
            @for($i = 0; $i < 5; $i++)
                <i class="ph ph-star" data-icon></i>
            @endfor
        </div>
        <div class="bss-rating-panel__count">{{ __(':count verified reviews', ['count' => number_format($totalReviews)]) }}</div>
    </div>
    <div class="bss-rating-panel__bars">
        @foreach([5, 4, 3, 2, 1] as $star)
            @php $pct = $distribution[$star] ?? 0; @endphp
            <div class="bss-rating-panel__row">
                <span class="bss-rating-panel__label">{{ $star }}</span>
                <div class="bss-rating-panel__track">
                    <div class="bss-rating-panel__fill" style="width: {{ $pct }}%"></div>
                </div>
                <span class="bss-rating-panel__pct">{{ $pct }}%</span>
            </div>
        @endforeach
    </div>
</div>
