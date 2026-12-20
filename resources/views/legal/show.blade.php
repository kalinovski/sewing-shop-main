@extends('layouts.app')

@php
    use App\Http\Controllers\LegalController;
    use App\Services\Legal\LegalData;
    $other = $document === 'terms' ? 'privacy' : 'terms';
    $otherTitle = LegalData::texts($legal)[$other]['title'];
@endphp

@section('title', $doc['title'] . ' — ' . config('shop.name'))

@section('content')
<div class="bss-container st-legal">
    @if($preview)
        <p class="st-legal__preview" role="status">
            {{ __('Draft: some seller details are still missing (marked in yellow).') }}
        </p>
    @endif

    {{-- Document language only: the shop around it keeps its own language. --}}
    <nav class="st-legal__langs" aria-label="{{ __('Document language') }}">
        @foreach(LegalData::LOCALES as $code => $name)
            @if($code === $legal)
                <strong lang="{{ $code }}" aria-current="page">{{ $name }}</strong>
            @else
                <a href="{{ LegalController::url($document, $code) }}" lang="{{ $code }}" hreflang="{{ $code }}">{{ $name }}</a>
            @endif
            @if(! $loop->last)<span aria-hidden="true">·</span>@endif
        @endforeach
    </nav>

    <article class="st-legal__doc" lang="{{ $legal }}">
        <h1>{{ $doc['title'] }}</h1>
        <p class="st-legal__other"><a href="{{ LegalController::url($other, $legal) }}">{{ $otherTitle }}</a></p>

        @foreach($doc['sections'] as $section)
            <section id="{{ $section['id'] }}" class="st-legal__section">
                <h2>{{ $section['title'] }}</h2>
                @foreach($section['items'] as $item)
                    @if(! isset($item['label_html']))
                        <p>{!! $item['html'] !!}</p>
                    @elseif($loop->first || ! isset($section['items'][$loop->index - 1]['label_html']))
                        <dl class="st-legal__fields">
                            @foreach(collect($section['items'])->slice($loop->index)->takeWhile(fn ($i) => isset($i['label_html'])) as $row)
                                <div><dt>{!! $row['label_html'] !!}</dt><dd>{!! $row['html'] !!}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                @endforeach

                @if($document === 'terms' && $section['id'] === 'refunds')
                    <div class="st-legal__eu" id="eu-withdrawal">
                        <p>{!! $doc['eu_html'] !!}</p>
                        <p class="st-legal__form">{!! $doc['model_form_html'] !!}</p>
                    </div>
                    @include('legal._withdrawal-form', ['legal' => $legal])
                @endif
            </section>
        @endforeach
    </article>
</div>
@endsection
