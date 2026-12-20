@php $address = $s['address'] !== '' ? $s['address'] : $contacts['address']; @endphp
<div class="pb-map pb-map--h-{{ $s['height'] }}">
    @if($address !== '')
        <button
            type="button"
            class="pb-map__facade"
            data-pb-map="https://www.google.com/maps?q={{ urlencode($address) }}&z={{ $s['zoom'] }}&output=embed"
            aria-label="{{ __('Show map') }}: {{ $address }}"
        >
            <i class="ph ph-map-pin" data-icon aria-hidden="true"></i>
            <span class="pb-map__address">{{ $address }}</span>
            <span class="pb-map__cta">{{ __('Show map') }}</span>
        </button>
    @elseif($preview ?? false)
        <div class="pb-placeholder">Адрес не задан: укажите его в блоке или в Настройки → Контакты</div>
    @endif
</div>
