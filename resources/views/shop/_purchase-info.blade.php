{{--
    What exactly is bought, before the buy button (consumer-rights brief, section 4): type, files,
    instruction languages, print formats, delivery, the refund rule and the terms. Shown in the shop's
    language; English / Russian / Kazakh versions can be switched inside this block only.
    $compact: just the refund rule (next to the buy button in the description pop-up).
--}}
@php
    use App\Services\Legal\LegalData;
    use App\Http\Controllers\LegalController;
    $compact = $compact ?? false;
    $store = app()->getLocale();
    $langs = [$store => \App\Support\Locales::all()[$store] ?? $store] + LegalData::LOCALES;
    $pdfs = \App\Models\ProductAsset::query()->where('product_id', $product->id)->where('kind', 'pdf')->orderBy('original_name')->pluck('original_name');
    $contents = $pdfs->isNotEmpty() ? $pdfs->implode(', ') : null;
    $formats = $product->print_formats ?: config('shop.print_formats_default');
    $ready = LegalData::ready();
    // One language's lines: official wording for EN / RU / KK, the translated English one otherwise.
    $line = function (string $key, string $lang, array $extra = []) {
        $official = array_key_exists($lang, LegalData::LOCALES);
        $text = $official ? LegalData::texts($lang)['ui'][$key] : __(LegalData::texts('en')['ui'][$key], [], $lang);

        return LegalData::fill($text, $official ? $lang : 'en', $extra);
    };
    $docLang = fn (string $lang) => array_key_exists($lang, LegalData::LOCALES) ? $lang : 'en';
@endphp
<div class="st-buyinfo @if($compact) st-buyinfo--compact @endif" data-st-local>
    @if(! $compact)
        <div class="st-buyinfo__langs" role="group" aria-label="{{ __('Language of this block') }}">
            @foreach($langs as $code => $name)
                <button type="button" data-st-local-lang="{{ $code }}" lang="{{ $code }}" aria-pressed="{{ $code === $store ? 'true' : 'false' }}">{{ $name }}</button>
            @endforeach
        </div>
    @endif
    @foreach($langs as $code => $name)
        @continue($compact && $code !== $store)
        <div data-l="{{ $code }}" lang="{{ $code }}" @if($code !== $store) hidden @endif>
            <p class="st-buyinfo__warning">
                <i class="ph ph-info" data-icon aria-hidden="true"></i>
                <span>{!! $line('warning', $code) !!}
                    @if($ready)<a href="{{ LegalController::url('terms', $docLang($code), 'refunds') }}">{!! $line('refund_link', $code) !!}</a>@endif</span>
            </p>
            @unless($compact)
                <ul class="st-buyinfo__facts">
                    @if($contents)
                        <li>{!! $line('contents', $code, ['product_contents' => $contents]) !!}@if($isBundle ?? false) · {{ __('The bundle is one item in your order.') }}@endif</li>
                    @endif
                    <li>{!! $line('languages', $code, ['product_languages' => $languages->implode(', ')]) !!}</li>
                    @if($formats)
                        <li>{!! $line('print_formats', $code, ['print_formats' => $formats]) !!}</li>
                    @endif
                    <li>{!! $line('delivery', $code) !!}</li>
                    @if($ready)
                        <li><a href="{{ LegalController::url('terms', $docLang($code)) }}">{!! $line('terms_link', $code) !!}</a></li>
                    @endif
                </ul>
            @endunless
        </div>
    @endforeach
</div>
