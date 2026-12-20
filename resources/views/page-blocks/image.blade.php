@php $image = ! empty($s['media_id']) ? ($media[$s['media_id']] ?? null) : null; @endphp
<figure class="pb-image pb-image--w-{{ $s['width'] }} pb-image--align-{{ $s['align'] }}">
    @if($image)
        @if($s['link'] !== '')<a href="{{ $s['link'] }}" @if(preg_match('~^https?://~', $s['link']) && ! str_starts_with($s['link'], url('/'))) target="_blank" rel="noopener" @endif>@endif
        <img
            src="{{ $image->urlFor('display') }}"
            alt="{{ $s['alt'] ?: $image->alt }}"
            loading="lazy"
            class="pb-image__img pb-image__img--h-{{ $s['height'] }}{{ $s['rounded'] ? ' pb-image__img--rounded' : '' }}"
            style="object-fit: {{ $s['fit'] }}"
        >
        @if($s['link'] !== '')</a>@endif
    @elseif($preview ?? false)
        <div class="pb-placeholder pb-image__img--h-{{ $s['height'] === 'auto' ? 'md' : $s['height'] }}">Изображение не выбрано</div>
    @endif
</figure>
