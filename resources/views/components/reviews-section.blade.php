@props([
    'reviews' => [],
    'heading' => 'Loved by beginners',
    'showSummary' => true,
    'averageRating' => 4.9,
    'totalReviews' => 1300,
    'allReviewsUrl' => null,
])

<section class="bss-container" style="padding-top:88px;padding-bottom:88px;">
    @if($showSummary)
        <div class="bss-reviews-summary">
            <div class="bss-reviews-score">
                <div class="fr bss-reviews-score__value">{{ number_format((float) $averageRating, 1) }}</div>
                <div class="bss-reviews-score__stars" aria-hidden="true">
                    @for($i = 0; $i < 5; $i++)
                        <i class="ph ph-star" data-icon></i>
                    @endfor
                </div>
                <div class="bss-reviews-score__count">{{ __(':count+ reviews', ['count' => number_format($totalReviews)]) }}</div>
            </div>
            <div>
                <span style="font-size:12px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:#A79EB4;">{{ __('Verified buyers on Etsy') }}</span>
                <h2 class="fr" style="font-size:38px;font-weight:500;color:#423A54;margin:10px 0 0;line-height:1.12;">{{ __($heading) }}</h2>
                <p style="font-size:16.5px;color:#6F6780;margin:12px 0 0;max-width:460px;">
                    {{ __('Real first makes from real beginners — the reason we design every pattern the way we do.') }}
                </p>
                @if($allReviewsUrl)
                    <a href="{{ $allReviewsUrl }}" style="display:inline-flex;align-items:center;gap:8px;margin-top:18px;font-size:14.5px;font-weight:600;color:#4B4359;text-decoration:none;">
                        {{ __('Read all reviews') }} <i class="ph ph-arrow-right" data-icon style="width:16px;height:16px;"></i>
                    </a>
                @endif
            </div>
        </div>
    @endif

    @if(count($reviews))
        <div class="bss-reviews-grid">
            @foreach($reviews as $review)
                <x-review-card :review="$review" />
            @endforeach
        </div>
    @endif
</section>
