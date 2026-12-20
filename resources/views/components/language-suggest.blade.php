{{--
    "This page is also in your language": offered once, from the language the visitor chose before
    (this browser), their account, or the browser's languages. The texts are in the offered language,
    the "stay" button in the page's language. The choice is kept in localStorage (and in the account).
--}}
@php
    $current = \App\Support\Locales::current();
    $all = \App\Support\Locales::all();
    $offers = collect($all)->except($current)->map(fn ($native, $code) => [
        'url' => \App\Support\Locales::urlFor($code),
        'text' => __('This page is also available in :language.', ['language' => $native], $code),
        'switch' => __('Switch to :language', ['language' => $native], $code),
    ]);
@endphp
@if(! isset($exception) && request()->isMethod('GET'))
<div class="st-langsuggest" role="dialog" aria-live="polite" aria-label="{{ __('Language') }}" hidden
     data-st-langsuggest
     data-current="{{ $current }}"
     data-account="{{ auth()->user()?->locale }}"
     data-save="{{ auth()->check() ? route('account.language.remember') : '' }}">
    <i class="ph ph-globe-simple st-langsuggest__icon" data-icon aria-hidden="true"></i>
    <p class="st-langsuggest__text" data-st-langsuggest-text></p>
    <div class="st-langsuggest__actions">
        <a class="st-btn st-btn--dark" href="#" data-st-langsuggest-switch></a>
        <button type="button" class="st-btn st-btn--ghost" data-st-langsuggest-stay>{{ __('Stay in :language', ['language' => $all[$current] ?? $current]) }}</button>
    </div>
    <script type="application/json" data-st-langsuggest-offers>@json($offers)</script>
</div>
@endif
