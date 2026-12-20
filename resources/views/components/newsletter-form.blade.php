@props([
    'source',
    'button' => __('Subscribe'),
    'formClass' => '',
    'buttonClass' => '',
    'placeholder' => __('Your email address'),
])
@php
    $inputId = 'news-email-' . $source;
    $mine = old('source') === $source;
    $done = session('newsletter.source') === $source ? session('newsletter.message') : null;
    $error = $mine ? ($errors->first('email') ?: $errors->first('form')) : null;
@endphp

{{-- Newsletter sign-up. Works without JS (redirects back); store.js sends it in place. --}}
<div class="st-newsbox" data-st-newsletter>
    @if($done)
        <div class="st-newsdone" role="status"><i class="ph ph-envelope-simple-open" data-icon aria-hidden="true"></i> <span>{!! $done !!}</span></div>
    @else
        <form method="post" action="{{ route('newsletter.subscribe') }}" class="st-newsform {{ $formClass }}" novalidate>
            @csrf
            <x-bot-trap :show-errors="false" />
            <input type="hidden" name="source" value="{{ $source }}">
            <label for="{{ $inputId }}" class="st-visually-hidden">{{ __('Your email address') }}</label>
            <input id="{{ $inputId }}" type="email" name="email" placeholder="{{ __($placeholder) }}" autocomplete="email" required
                   value="{{ $mine ? old('email') : auth()->user()?->email }}"
                   aria-describedby="{{ $inputId }}-msg" @if($error) aria-invalid="true" @endif>
            <button type="submit" class="{{ $buttonClass }}">{{ __($button) }}</button>
        </form>
        <div class="st-newsmsg @if($error) is-error @endif" id="{{ $inputId }}-msg" aria-live="polite">{{ $error }}</div>
    @endif
</div>
