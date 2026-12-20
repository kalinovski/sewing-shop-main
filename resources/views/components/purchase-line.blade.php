@props(['item', 'date' => null])

@php
    use App\Models\OrderItem;
    use App\Services\Legal\LegalData;
    $product = $item->product;
    $order = $item->order;
    $img = $product?->mainImageMedia();
    $pdfs = $item->pdfs();
    $youtube = $product?->linkOfType('youtube');
    $locale = app()->getLocale();
    $downloads = app(\App\Services\Orders\Downloads::class);
    $canDownload = $downloads->allowed($item);
    $canWithdraw = $order->isPaid() && app(\App\Services\Orders\Withdrawals::class)->autoEligible($item);
    $claim = $order->claims()->get()->first(fn ($c) => in_array($item->id, (array) $c->item_ids, true));
@endphp

<li class="st-line st-line--purchase">
    <span class="st-line__img">
        @if($img)<img src="{{ $img->thumb_url }}" alt="" loading="lazy" decoding="async">@endif
    </span>
    <div class="st-line__body">
        @if($product)
            <a href="{{ route('shop.show', $product) }}" class="st-line__name">{{ $item->product_name }}</a>
        @else
            <span class="st-line__name">{{ $item->product_name }}</span>
        @endif
        <div class="st-line__meta">
            @if($date){{ __('Bought :date', ['date' => $date->translatedFormat('j F Y')]) }} · @endif
            {{ __('Item :id', ['id' => $order->number.'-'.$item->id]) }}
            @if($item->status === OrderItem::REFUNDED)
                · <span class="st-badge">{{ LegalData::line('status_refunded', $locale) }}</span>
            @elseif($item->status === OrderItem::WITHDRAWING || $claim?->status === \App\Models\OrderClaim::UNDER_REVIEW)
                · <span class="st-badge">{{ LegalData::line('status_review', $locale) }}</span>
            @elseif($claim)
                · <span class="st-badge">{{ LegalData::line('status_received', $locale) }}</span>
            @endif
        </div>

        <div class="st-line__downloads">
            @if($canDownload)
                @forelse($pdfs as $pdf)
                    <a href="{{ route('account.order.file', [$order, $item, $pdf]) }}" class="st-btn st-btn--dark" rel="nofollow">
                        <i class="ph ph-download-simple" data-icon aria-hidden="true"></i>
                        {{ LegalData::line('download', $locale) }}@if($pdfs->count() > 1) · {{ pathinfo($pdf->original_name, PATHINFO_FILENAME) }}@endif
                    </a>
                @empty
                    <p class="st-line__pending">{{ __('We are preparing the files for this pattern. You will get an email as soon as they are ready.') }}</p>
                @endforelse
                @if($youtube)
                    <a href="{{ $youtube->url }}" class="st-btn st-btn--outline" target="_blank" rel="noopener noreferrer">
                        <i class="ph ph-play" data-icon aria-hidden="true"></i> {{ __('Video tutorial') }}
                    </a>
                @endif
            @elseif($order->isPaid() && ! $order->hasDeliveryConsent() && $item->isActive())
                <p class="st-line__pending">{{ __('Please contact us to receive the files of this order.') }}</p>
            @endif
        </div>

        @if($order->isPaid() && $item->status !== OrderItem::REFUNDED)
            <div class="st-line__claims">
                @if($canWithdraw)
                    <a href="{{ route('withdrawal.start', ['order' => $order->number, 'item' => $item->id]) }}">{{ LegalData::line('withdraw', $locale) }}</a>
                    <span aria-hidden="true">·</span>
                @endif
                <a href="{{ route('withdrawal.start', ['order' => $order->number, 'item' => $item->id, 'kind' => 'problem']) }}">{{ LegalData::line('report_problem', $locale) }}</a>
            </div>
        @endif
    </div>
</li>
