@props(['showErrors' => true])
@php
    $guard = app(\App\Services\Spam\BotGuard::class);
    $hpId = 'f-' . $guard::HONEYPOT . '-' . \Illuminate\Support\Str::random(6);
@endphp
{{-- Spam protection: invisible to people, see App\Http\Middleware\BlockBots. --}}
<div class="st-hp" aria-hidden="true">
    <label for="{{ $hpId }}">{{ __('Leave this field empty') }}</label>
    <input id="{{ $hpId }}" type="text" name="{{ $guard::HONEYPOT }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ $guard::STAMP }}" value="{{ $guard->stamp() }}">
@if($siteKey = $guard->turnstileSiteKey())
    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-appearance="interaction-only"></div>
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
@if($showErrors)
    @error('form')
        <div class="st-notice st-notice--warn" role="alert">{{ $message }}</div>
    @enderror
@endif
