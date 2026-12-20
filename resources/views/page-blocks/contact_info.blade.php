@php
    $rows = array_filter([
        $s['show_email'] && $contacts['email'] !== '' ? ['icon' => 'envelope-simple', 'tone' => 'mail', 'label' => __('Email us'), 'value' => $contacts['email'], 'href' => 'mailto:'.$contacts['email']] : null,
        $s['show_phone'] && $contacts['phone'] !== '' ? ['icon' => 'phone', 'tone' => 'mail', 'label' => __('Call us'), 'value' => $contacts['phone'], 'href' => 'tel:'.preg_replace('~[^\d+]~', '', $contacts['phone'])] : null,
        $s['show_address'] && $contacts['address'] !== '' ? ['icon' => 'map-pin', 'tone' => 'clock', 'label' => __('Address'), 'value' => $contacts['address'], 'href' => null] : null,
        $s['show_hours'] && $contacts['hours'] !== '' ? ['icon' => 'clock', 'tone' => 'clock', 'label' => __('Response time'), 'value' => __($contacts['hours']), 'href' => null] : null,
    ]);
@endphp
<div class="pb-info">
    @if($s['heading'] !== '')<h2 class="pb-text__heading pb-text__heading--h3">{{ __($s['heading']) }}</h2>@endif
    @if($rows)
        <div class="bss-contact-card">
            @foreach($rows as $row)
                <div class="bss-contact-card__row">
                    <div class="bss-contact-card__icon bss-contact-card__icon--{{ $row['tone'] }}"><i class="ph ph-{{ $row['icon'] }}" data-icon aria-hidden="true"></i></div>
                    <div>
                        <div class="bss-contact-card__label">{{ $row['label'] }}</div>
                        @if($row['href'])
                            <a href="{{ $row['href'] }}" class="bss-contact-card__value">{{ $row['value'] }}</a>
                        @else
                            <div class="bss-contact-card__value">{{ $row['value'] }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @elseif($preview ?? false)
        <div class="pb-placeholder">Контакты не заданы: Настройки → Контакты</div>
    @endif
    @if($s['show_social'] ?? false)
        @include('page-blocks.social', ['s' => ['heading' => 'Follow along', 'padding' => 'none']])
    @endif
</div>
