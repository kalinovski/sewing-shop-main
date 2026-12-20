{{--
    The two separate consents (both start empty), the refund rule and the terms line, in the shop's
    language with EN / RU / KK versions switchable inside this block only. Changing the block's language
    clears the boxes, so the customer confirms the text they read.
--}}
@php
    $store = app()->getLocale();
    $old = old('consent_locale', $store);
    $lang = array_key_exists($old, $consentLanguages) ? $old : $store;
@endphp
<div class="st-consent" data-st-consent data-lang="{{ $lang }}">
    <input type="hidden" name="consent_locale" value="{{ $lang }}" data-st-consent-locale>
    <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
    <input type="hidden" name="privacy_ticked_at" value="" data-st-ticked="privacy">
    <input type="hidden" name="digital_ticked_at" value="" data-st-ticked="digital">

    @if(count($consentLanguages) > 1)
        <div class="st-consent__langs" role="group" aria-label="{{ __('Language of this block') }}">
            @foreach($consentLanguages as $code => $name)
                <button type="button" class="st-consent__lang" data-st-consent-lang="{{ $code }}" lang="{{ $code }}" aria-pressed="{{ $code === $lang ? 'true' : 'false' }}">{{ $name }}</button>
            @endforeach
        </div>
    @endif

    @php($each = fn (string $key) => collect($consentTexts)->map(fn ($t, $code) => '<span data-l="'.e($code).'" lang="'.e($code).'"'.($code === $lang ? '' : ' hidden').'>'.$t[$key].'</span>')->implode(''))

    <p class="st-consent__warning"><i class="ph ph-info" data-icon aria-hidden="true"></i> <span>{!! collect($consentTexts)->map(fn ($t, $code) => '<span data-l="'.e($code).'" lang="'.e($code).'"'.($code === $lang ? '' : ' hidden').'>'.$t['warning'].' '.$t['refund_link'].'</span>')->implode('') !!}</span></p>

    <label class="st-check st-check--block">
        <input type="checkbox" name="privacy_consent" value="1" data-st-consent-box="privacy" @error('privacy_consent') aria-invalid="true" @enderror aria-describedby="privacy-consent-error">
        <span>{!! $each('privacy') !!}</span>
    </label>
    <details class="st-consent__full">
        <summary>{!! $each('show_full') !!}</summary>
        <div class="st-consent__fulltext"><strong>{!! $each('full_title') !!}</strong><p>{!! $each('full') !!}</p></div>
    </details>
    <p class="st-field__error" id="privacy-consent-error" data-st-consent-error="privacy" @if(! $errors->has('privacy_consent')) hidden @endif>
        @error('privacy_consent'){{ $message }}@else{!! $each('error_privacy') !!}@enderror
    </p>

    <label class="st-check st-check--block">
        <input type="checkbox" name="digital_consent" value="1" data-st-consent-box="digital" @error('digital_consent') aria-invalid="true" @enderror aria-describedby="digital-consent-error">
        <span>{!! $each('digital') !!}</span>
    </label>
    <p class="st-field__error" id="digital-consent-error" data-st-consent-error="digital" @if(! $errors->has('digital_consent')) hidden @endif>
        @error('digital_consent'){{ $message }}@else{!! $each('error_digital') !!}@enderror
    </p>

    <p class="st-consent__accept">{!! $each('accept') !!}
        {!! __('See also the :link.', ['link' => '<a href="'.e(route('pages.show', 'commercial-license')).'" target="_blank" rel="noopener">'.e(__('pattern license')).'</a>']) !!}</p>
</div>
