<div class="pb-text">
    @if(($s['eyebrow'] ?? '') !== '')
        <span class="bss-eyebrow pb-text__eyebrow pb-align-{{ $s['heading_align'] }}">{{ __($s['eyebrow']) }}</span>
    @endif
    @if($s['heading'] !== '')
        <{{ $s['level'] }} class="pb-text__heading pb-align-{{ $s['heading_align'] }} pb-text__heading--{{ $s['level'] }}">{{ __($s['heading']) }}</{{ $s['level'] }}>
    @endif
    @if($s['text'] !== '')
        <div class="pb-text__body pb-align-{{ $s['text_align'] }}">
            @foreach(preg_split('/\n\s*\n/', __($s['text'])) as $paragraph)
                <p>{!! nl2br(e($paragraph)) !!}</p>
            @endforeach
        </div>
    @endif
    @if(! empty($s['buttons']))
        <div class="pb-buttons pb-buttons--{{ $s['text_align'] === 'justify' ? 'left' : $s['text_align'] }}">
            @foreach($s['buttons'] as $button)
                <a href="{{ $button['url'] }}" class="pb-btn pb-btn--{{ $button['style'] }}"@if(preg_match('~^https?://~', $button['url']) && ! str_starts_with($button['url'], url('/'))) target="_blank" rel="noopener"@endif>{{ __($button['label']) }}</a>
            @endforeach
        </div>
    @endif
    @if($s['heading'] === '' && $s['text'] === '' && empty($s['buttons']) && ($preview ?? false))
        <div class="pb-placeholder">Заголовок и текст</div>
    @endif
</div>
