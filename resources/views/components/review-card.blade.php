@props(['review'])

@php
    $name = $review->reviewer_name ?? $review['name'];
    $initial = mb_substr($name, 0, 1);
    $rating = (int) ($review->rating ?? $review['rating'] ?? 5);
    $meta = $review->meta ?? $review['meta'] ?? '';
    $text = $review->body ?? $review['text'];
    $verified = $review->is_verified ?? ($review['verified'] ?? true);
@endphp

<div class="bss-review-card">
    <div class="bss-review-card__stars" aria-label="{{ __(':rating out of 5 stars', ['rating' => $rating]) }}">
        @for($i = 0; $i < $rating; $i++)
            <i class="ph ph-star" data-icon aria-hidden="true"></i>
        @endfor
    </div>
    <p class="bss-review-card__text">{{ $text }}</p>
    <div class="bss-review-card__author">
        <div class="bss-review-card__avatar">{{ $initial }}</div>
        <div style="line-height:1.3;min-width:0;">
            <div style="font-size:14px;font-weight:700;color:#423A54;display:flex;align-items:center;gap:6px;">
                {{ $name }}
                @if($verified)
                    <i class="ph ph-seal-check" data-icon style="width:14px;height:14px;color:#6C7850;" aria-hidden="true"></i>
                @endif
            </div>
            @if($meta)
                <div style="font-size:12.5px;color:#A79EB2;">{{ $meta }}</div>
            @endif
        </div>
    </div>
</div>
