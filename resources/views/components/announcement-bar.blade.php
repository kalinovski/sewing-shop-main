@php
    $messages = array_values(array_filter(config('shop.announcements', [config('shop.announcement')])));
@endphp

@if(count($messages))
    <div class="st-strip" data-st-strip>
        <div class="st-strip__inner" aria-live="polite">
            @foreach($messages as $i => $message)
                <p class="st-strip__msg" @if($i > 0) hidden @endif>{{ __($message) }}</p>
            @endforeach
        </div>
    </div>
@endif
