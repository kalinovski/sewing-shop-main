@props(['lesson'])

<a href="{{ $lesson['url'] ?? '#' }}" class="bss-lesson-card">
    <div class="bss-lesson-card__icon">
        <i class="ph ph-{{ $lesson['icon'] }}" data-icon aria-hidden="true"></i>
    </div>
    <div class="bss-lesson-card__body">
        <div class="fr bss-lesson-card__title">{{ __($lesson['title']) }}</div>
        <div class="bss-lesson-card__time">
            <i class="ph ph-clock" data-icon aria-hidden="true"></i>
            {{ __($lesson['time']) }}
        </div>
    </div>
</a>
