@props(['title', 'intro' => null])

<div class="st-wrap">
    <div class="st-auth">
        <h1 class="st-auth__title">{{ __($title) }}</h1>
        @if($intro)
            <p class="st-auth__intro">{{ $intro }}</p>
        @endif

        @if(session('status'))
            <div class="st-notice" role="status">{{ session('status') }}</div>
        @endif

        {{ $slot }}

        @isset($footer)
            <div class="st-auth__foot">{{ $footer }}</div>
        @endisset
    </div>
</div>
