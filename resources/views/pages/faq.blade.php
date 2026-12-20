@extends('layouts.app')

@section('title', ($page?->meta_title ?: __('Frequently Asked Questions')) . ' — ' . config('shop.name'))
@section('meta_description', $page?->meta_description ?: __('Answers to common questions about our PDF sewing patterns, downloads, printing and video tutorials.'))

@push('styles')
<style>
    .faq { max-width: 820px; margin: 0 auto; padding: 48px 20px 72px; }
    .faq__title { margin: 6px 0 8px; color: #4a3c78; font-size: clamp(30px, 4vw, 42px); line-height: 1.15; }
    .faq__lead { margin: 0 0 32px; color: #5f5a6e; font-size: 17px; }
    .faq__topic { margin: 36px 0 10px; color: #4a3c78; font-size: 21px; }
    .faq__item { border-bottom: 1px solid #e7e3ef; }
    .faq__item summary { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 2px; cursor: pointer; list-style: none; font-size: 17px; font-weight: 600; color: #2b2540; }
    .faq__item summary::-webkit-details-marker { display: none; }
    .faq__item summary::after { content: '+'; flex: none; color: #4a3c78; font-size: 22px; font-weight: 400; line-height: 1; transition: transform .2s; }
    .faq__item[open] summary::after { transform: rotate(45deg); }
    .faq__answer { padding: 0 2px 18px; color: #4b4659; font-size: 16px; line-height: 1.6; }
    .faq__answer p { margin: 0 0 10px; }
    .faq__answer a { color: #4a3c78; text-decoration: underline; }
    .faq__empty { padding: 32px 0; color: #6b6680; }
    .faq__toc { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 8px; }
    .faq__toc a { padding: 7px 14px; border-radius: 999px; background: #f4f1fa; color: #4a3c78; font-size: 15px; text-decoration: none; }
    .faq__toc a:hover { background: #e9e3f6; }
    .faq__topic { scroll-margin-top: 140px; }
    .faq__contact { margin-top: 48px; padding: 26px 28px; border-radius: 18px; background: #f4f1fa; color: #4b4659; }
    .faq__contact-title { margin: 0 0 6px; color: #4a3c78; font-size: 22px; }
    .faq__contact p { margin: 0 0 16px; line-height: 1.55; }
    .faq__contact-btn { display: inline-block; padding: 11px 22px; border-radius: 999px; background: #4a3c78; color: #fff !important; font-weight: 600; text-decoration: none; }
    .faq__contact-btn:hover { background: #3b2f63; }
</style>
@endpush

@section('content')
    <section class="faq">
        <span class="bss-eyebrow">{{ __('Help') }}</span>
        <h1 class="fr faq__title">{{ __('Frequently Asked Questions') }}</h1>
        <p class="faq__lead">{{ __('Find help with choosing a pattern, downloading your files, and getting started.') }}</p>

        @if($faqSections->isEmpty())
            <p class="faq__empty">{{ __('Questions and answers will appear here soon.') }}</p>
        @else
            @if($faqSections->count() > 1)
                <nav class="faq__toc" aria-label="{{ __('Sections') }}">
                    @foreach($faqSections as $section)
                        <a href="#{{ $section->code }}">{{ $section->title }}</a>
                    @endforeach
                </nav>
            @endif

            @foreach($faqSections as $section)
                <h2 class="fr faq__topic" id="{{ $section->code }}">{{ $section->title }}</h2>
                @foreach($section->items as $item)
                    <details class="faq__item" id="{{ $item->code ?: 'faq-'.$item->id }}">
                        <summary>{{ $item->question }}</summary>
                        <div class="faq__answer">
                            @foreach(preg_split('/\n\s*\n/', trim($item->answer)) as $paragraph)
                                <p>{!! nl2br(e($paragraph)) !!}</p>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            @endforeach

            @php
                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqSections->flatMap(fn ($section) => $section->items)->map(fn ($item) => [
                        '@type' => 'Question',
                        'name' => $item->question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item->answer],
                    ])->values()->all(),
                ];
            @endphp
            <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endif

        <div class="faq__contact">
            <h2 class="fr faq__contact-title">{{ __('Still have questions?') }}</h2>
            <p>{{ __('We’d love to help! If you’re stuck on a sewing step, please include the pattern name, the step number, and a photo of your work if possible.') }}</p>
            <a class="faq__contact-btn" href="{{ route('pages.show', 'contact') }}">{{ __('Contact Us') }}</a>
        </div>
    </section>
@endsection
