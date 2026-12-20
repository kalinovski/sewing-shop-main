@props(['variant' => 'menu'])
@php
    $current = \App\Support\Locales::current();
    $languages = \App\Support\Locales::all();
@endphp
@if($variant === 'list')
    {{-- Mobile drawer: plain list of languages --}}
    <nav class="st-drawer__langs" aria-label="{{ __('Language') }}">
        @foreach($languages as $code => $name)
            <a href="{{ \App\Support\Locales::urlFor($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" data-st-lang-pick="{{ $code }}" @class(['is-active' => $code === $current]) @if($code === $current) aria-current="true" @endif>{{ $name }}</a>
        @endforeach
    </nav>
@else
    <details {{ $attributes->class(["st-lang"]) }} data-st-lang>
        <summary class="st-icon-btn st-lang__btn" aria-label="{{ __('Language') }}: {{ $languages[$current] ?? $current }}" title="{{ __('Language') }}">
            <i class="ph ph-globe-simple" data-icon aria-hidden="true"></i>
            <span class="st-lang__code">{{ strtoupper($current) }}</span>
        </summary>
        <ul class="st-lang__menu">
            @foreach($languages as $code => $name)
                <li>
                    <a href="{{ \App\Support\Locales::urlFor($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" data-st-lang-pick="{{ $code }}" @class(['is-active' => $code === $current]) @if($code === $current) aria-current="true" @endif>
                        {{ $name }}
                        @if($code === $current)<i class="ph ph-check" data-icon aria-hidden="true"></i>@endif
                    </a>
                </li>
            @endforeach
        </ul>
    </details>
@endif
