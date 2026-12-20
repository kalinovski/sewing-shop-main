{{-- "Your choices" row: each chosen filter as a pill that removes it. Needs $catalogFilters, $urlFor, $clearUrl. --}}
@php $chosen = $catalogFilters->chosen(); @endphp
@if($chosen !== [])
    <div class="st-activefilters" aria-label="{{ __('Your choices') }}">
        <span class="st-activefilters__label">{{ __('Your choices:') }}</span>
        @foreach($chosen as $item)
            <a class="st-pill" rel="nofollow"
               href="{{ $urlFor($item['param'] === 'price' ? $catalogFilters->without('price') : $catalogFilters->toggle($item['param'], $item['value'])) }}">
                {{ __($item['label']) }} <i class="ph ph-x" data-icon aria-hidden="true"></i><span class="st-visually-hidden">{{ __('(remove)') }}</span>
            </a>
        @endforeach
        @if(count($chosen) > 1)
            <a class="st-activefilters__clear" href="{{ $clearUrl }}">{{ __('Clear all') }}</a>
        @endif
    </div>
@endif
