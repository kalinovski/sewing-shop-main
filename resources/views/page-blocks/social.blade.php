@php
    $icons = ['instagram' => 'instagram-logo', 'pinterest' => 'pinterest-logo', 'youtube' => 'youtube-logo', 'facebook' => 'facebook-logo', 'tiktok' => 'tiktok-logo', 'etsy' => 'storefront'];
    $links = collect($contacts['social_links'])->map(fn ($link) => [
        'key' => $link['network'],
        'label' => $link['label'] ?: \App\Models\SiteSetting::SOCIAL_NETWORKS[$link['network']],
        'url' => $link['url'],
    ]);
    $handle = function (string $url): string {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $last = $path === '' ? '' : basename($path);

        return $last === '' ? (string) parse_url($url, PHP_URL_HOST) : (str_starts_with($last, '@') ? $last : '@'.$last);
    };
@endphp
<div class="bss-contact-social pb-social">
    @if($s['heading'] !== '' && ($links->isNotEmpty() || ($preview ?? false)))<div class="bss-contact-social__label">{{ __($s['heading']) }}</div>@endif
    @if($links->isNotEmpty())
        <div class="bss-contact-social__list">
            @foreach($links as $link)
                <a href="{{ $link['url'] }}" class="bss-contact-social__link" target="_blank" rel="noopener noreferrer">
                    <span class="bss-contact-social__badge"><i class="ph ph-{{ $icons[$link['key']] }}" data-icon aria-hidden="true"></i></span>
                    <span>
                        <span class="bss-contact-social__name">{{ $link['label'] }}</span>
                        <span class="bss-contact-social__handle">{{ $handle($link['url']) }}</span>
                    </span>
                    <i class="ph ph-arrow-up-right" data-icon aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    @elseif($preview ?? false)
        <div class="pb-placeholder">Ссылки на соцсети не заданы: Настройки → Контакты</div>
    @endif
</div>
