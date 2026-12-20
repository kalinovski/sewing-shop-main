{{-- Page links for an opened ?page=N: previous / numbers (first, last, current ±2) / next. --}}
@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    // Page 1 is the plain address (no ?page=1 duplicate of it).
    $pageUrl = fn (int $page) => $page === 1
        ? rtrim(preg_replace('/([?&])page=1(&|$)/', '$1', $paginator->url(1)), '?&')
        : $paginator->url($page);
    $pages = collect([1, $last])->merge(range(max(1, $current - 2), min($last, $current + 2)))->unique()->sort()->values();
@endphp
@if($last > 1)
    <nav class="st-pager" aria-label="{{ __('Pages') }}">
        @if($current > 1)
            <a href="{{ $pageUrl($current - 1) }}" rel="prev" class="st-pager__step"><i class="ph ph-arrow-left" data-icon aria-hidden="true"></i> {{ __('Previous') }}</a>
        @endif
        <span class="st-pager__pages">
            @foreach($pages as $i => $page)
                @if($i > 0 && $page - $pages[$i - 1] > 1)
                    <span class="st-pager__gap" aria-hidden="true">…</span>
                @endif
                @if($page === $current)
                    <span class="st-pager__num is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $pageUrl($page) }}" class="st-pager__num">{{ $page }}</a>
                @endif
            @endforeach
        </span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="st-pager__step">{{ __('Next') }} <i class="ph ph-arrow-right" data-icon aria-hidden="true"></i></a>
        @endif
    </nav>
@endif
