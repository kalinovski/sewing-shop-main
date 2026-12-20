@php $videos = \App\Support\PageBlocks::videos($s['urls']); @endphp
<div class="pb-video">
    @if($s['heading'] !== '')<h2 class="pb-text__heading pb-text__heading--h2">{{ __($s['heading']) }}</h2>@endif
    @if($videos)
        <div class="pb-video__grid pb-video__grid--{{ min($s['per_row'], count($videos)) }}">
            @foreach($videos as $video)
                <div class="pb-video__item">
                    <button type="button" class="pb-video__facade" data-pb-video="{{ $video['id'] }}" @if($video['start']) data-start="{{ $video['start'] }}" @endif aria-label="{{ __('Play video') }}">
                        <img src="https://i.ytimg.com/vi/{{ $video['id'] }}/hqdefault.jpg" alt="" loading="lazy">
                        <span class="pb-video__play"><i class="ph-fill ph-play" data-icon aria-hidden="true"></i></span>
                    </button>
                </div>
            @endforeach
        </div>
    @elseif($preview ?? false)
        <div class="pb-placeholder">Добавьте ссылки на видео YouTube</div>
    @endif
</div>
