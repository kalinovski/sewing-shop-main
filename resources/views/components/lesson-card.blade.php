@props(['lesson'])

<a href="{{ $lesson['url'] ?? '#' }}" class="bss-lesson-card">
    <div class="bss-lesson-card__icon">
        <i data-lucide="{{ $lesson['icon'] }}" aria-hidden="true"></i>
    </div>
    <div class="bss-lesson-card__body">
        <div class="fr bss-lesson-card__title">{{ $lesson['title'] }}</div>
        <div class="bss-lesson-card__time">
            <i data-lucide="clock" aria-hidden="true"></i>
            {{ $lesson['time'] }}
        </div>
    </div>
</a>
