@props(['items' => []])

@if(count($items))
    <nav class="bss-breadcrumbs" aria-label="{{ __('Breadcrumb') }}">
        @foreach($items as $index => $item)
            @if($index > 0)
                <span aria-hidden="true">/</span>
            @endif

            @if(!empty($item['url']) && $index < count($items) - 1)
                <a href="{{ $item['url'] }}">{{ __($item['label']) }}</a>
            @else
                <span class="bss-breadcrumbs__current">{{ __($item['label']) }}</span>
            @endif
        @endforeach
    </nav>
@endif
