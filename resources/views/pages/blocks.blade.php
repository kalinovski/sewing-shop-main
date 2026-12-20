@extends('layouts.app')

@section('title', __($page->meta_title ?: $page->title) . ' — ' . config('shop.name'))
@if($page->meta_description ?: $page->excerpt)
    @section('meta_description', $page->meta_description ?: $page->excerpt)
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/page-blocks.css') }}?v={{ filemtime(public_path('css/page-blocks.css')) }}">
    @if($preview ?? false)
        {{-- Editor preview: no cookie banner over the blocks. --}}
        <style>.bss-cookie-banner { display: none !important; }</style>
    @endif
@endpush

@php
    $preview = $preview ?? false;
    $contacts = \App\Models\SiteSetting::contacts();
    $media = \App\Models\Media::query()->whereIn('id', \App\Support\PageBlocks::mediaIds($blocks))->get()->keyBy('id');
@endphp

@section('content')
    <div class="pb-page{{ $preview ? ' pb-page--preview' : '' }}">
        @php
            // On the site an image block without a picture is left out; a container shows only the cells
            // that have something, so the rest share the row. The editor preview keeps them as placeholders.
            $shown = fn ($b) => $b && ($preview || $b['type'] !== 'image' || isset($media[$b['settings']['media_id'] ?? 0]));
            $blocks = collect($blocks)->map(function ($block) use ($shown, $preview) {
                if ($block['type'] === 'container' && ! $preview) {
                    $block['cells'] = array_values(array_filter($block['cells'], $shown));
                    $block['settings']['columns'] = max(1, count($block['cells']));
                    return $block['cells'] ? $block : null;
                }
                return $shown($block) ? $block : null;
            })->filter()->values()->all();
        @endphp
        @forelse($blocks as $block)
            @php $s = $block['settings']; @endphp
            <section
                class="pb-row pb-pad-{{ $s['padding'] ?? 'md' }}{{ ($block['type'] === 'container' && ($s['background'] ?? 'none') !== 'none') ? ' pb-bg-'.$s['background'] : '' }}"
                data-block-id="{{ $block['id'] }}"
            >
                <div class="pb-wrap">
                    @if($block['type'] === 'container')
                        <div class="pb-grid pb-grid--{{ $s['columns'] }} pb-gap-{{ $s['gap'] }} pb-valign-{{ $s['valign'] }}">
                            @foreach($block['cells'] as $cell)
                                @if($cell)
                                    <div class="pb-cell pb-pad-{{ $cell['settings']['padding'] ?? 'md' }}" data-block-id="{{ $cell['id'] }}">
                                        @include('page-blocks.'.$cell['type'], ['s' => $cell['settings'], 'blockId' => $cell['id']])
                                    </div>
                                @else
                                    <div class="pb-cell pb-cell--empty">
                                        @if($preview)<div class="pb-placeholder">Пустая ячейка</div>@endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        @include('page-blocks.'.$block['type'], ['s' => $s, 'blockId' => $block['id']])
                    @endif
                </div>
            </section>
        @empty
            @if($preview)
                <div class="pb-wrap"><div class="pb-placeholder pb-placeholder--page">Добавьте первый блок слева</div></div>
            @endif
        @endforelse
    </div>
@endsection

@push('scripts')
<script>
(() => {
    // YouTube and map load only on click: lighter pages, no third-party requests until asked.
    document.addEventListener('click', (event) => {
        const video = event.target.closest('[data-pb-video]');
        if (video) {
            event.preventDefault();
            const frame = document.createElement('iframe');
            frame.src = `https://www.youtube-nocookie.com/embed/${video.dataset.pbVideo}?autoplay=1&rel=0${video.dataset.start ? '&start=' + video.dataset.start : ''}`;
            frame.title = video.getAttribute('aria-label') || 'YouTube video';
            frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            frame.allowFullscreen = true;
            video.replaceWith(frame);
            return;
        }
        const map = event.target.closest('[data-pb-map]');
        if (map) {
            event.preventDefault();
            const frame = document.createElement('iframe');
            frame.src = map.dataset.pbMap;
            frame.title = map.getAttribute('aria-label') || 'Map';
            frame.loading = 'lazy';
            frame.referrerPolicy = 'no-referrer-when-downgrade';
            map.replaceWith(frame);
        }
    });
})();
</script>
@if($preview)
<script>
(() => {
    // Editor preview: clicks select a block in the editor; links and forms do nothing.
    const mark = (id) => {
        document.querySelectorAll('.pb-selected').forEach((el) => el.classList.remove('pb-selected'));
        const el = id && document.querySelector(`[data-block-id="${CSS.escape(id)}"]`);
        if (el) {
            el.classList.add('pb-selected');
            const box = el.getBoundingClientRect();
            if (box.top < 0 || box.bottom > window.innerHeight) el.scrollIntoView({ block: 'center' });
        }
    };
    document.addEventListener('click', (event) => {
        const target = event.target.closest('[data-block-id]');
        if (event.target.closest('a, button[type=submit], form')) event.preventDefault();
        if (target) parent.postMessage({ type: 'pb-select', id: target.dataset.blockId }, '*');
    }, true);
    document.addEventListener('submit', (event) => event.preventDefault(), true);
    window.addEventListener('message', (event) => {
        if (event.data?.type === 'pb-highlight') mark(event.data.id);
    });
    parent.postMessage({ type: 'pb-ready' }, '*');
})();
</script>
@endif
@endpush
