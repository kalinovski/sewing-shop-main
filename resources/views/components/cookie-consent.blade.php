@php
    $cookieCategories = [
        [
            'id' => 'necessary',
            'title' => 'Strictly necessary cookies',
            'description' => 'These cookies are essential for the website to work: security, session login, and remembering your cookie preferences. The site cannot function properly without them.',
            'details' => 'Examples: session cookie, CSRF protection, cookie consent choice.',
            'required' => true,
        ],
        [
            'id' => 'functional',
            'title' => 'Functional cookies',
            'description' => 'These cookies remember choices you make, such as language or region, so the site can provide enhanced and more personal features.',
            'details' => 'Examples: preferred language, recently viewed patterns, saved UI settings.',
            'required' => false,
        ],
        [
            'id' => 'performance',
            'title' => 'Performance cookies',
            'description' => 'These cookies help us understand how visitors use the site, which pages are popular, and where we can improve. Data is collected in aggregate form.',
            'details' => 'Examples: page views, traffic sources, load times, anonymous analytics.',
            'required' => false,
        ],
        [
            'id' => 'targeting',
            'title' => 'Targeting cookies',
            'description' => 'These cookies may be set by us or our partners to build a profile of your interests and show more relevant content or ads on other sites.',
            'details' => 'Examples: remarketing, social media embeds, personalized offers.',
            'required' => false,
        ],
    ];
@endphp

<div
    class="bss-cookie-banner"
    data-bss-cookie-banner
    hidden
    role="dialog"
    aria-live="polite"
    aria-label="{{ __('Cookie notice') }}"
>
    <div class="bss-cookie-banner__inner">
        <p class="bss-cookie-banner__text">
            {{ __('We use cookies to keep the site working, understand how it’s used, and improve your experience.') }}
            {{ __('You can accept all cookies, decline optional ones, or manage preferences.') }}
        </p>
        <div class="bss-cookie-banner__actions">
            <button type="button" class="bss-cookie-banner__btn bss-cookie-banner__btn--ghost" data-bss-cookie-decline>
                {{ __('Decline') }}
            </button>
            <button type="button" class="bss-cookie-banner__btn bss-cookie-banner__btn--ghost" data-bss-cookie-manage>
                {{ __('Manage preferences') }}
            </button>
            <button type="button" class="bss-cookie-banner__btn" data-bss-cookie-accept>
                {{ __('Accept') }}
            </button>
        </div>
    </div>
</div>

<div
    class="bss-cookie-prefs"
    data-bss-cookie-prefs
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="bss-cookie-prefs-title"
>
    <div class="bss-cookie-prefs__backdrop" data-bss-cookie-close></div>

    <div class="bss-cookie-prefs__panel">
        <div class="bss-cookie-prefs__head">
            <h2 id="bss-cookie-prefs-title" class="bss-cookie-prefs__title">{{ __('Manage consent preferences') }}</h2>
            <div class="bss-cookie-prefs__head-actions">
                <button type="button" class="bss-cookie-prefs__btn bss-cookie-prefs__btn--ghost" data-bss-cookie-reject-all>
                    {{ __('Reject all') }}
                </button>
                <button type="button" class="bss-cookie-prefs__btn" data-bss-cookie-accept-all>
                    {{ __('Accept all') }}
                </button>
            </div>
        </div>

        <p class="bss-cookie-prefs__intro">
            {{ __('We use cookies to optimize website functionality, analyze performance, and provide a personalized experience.') }}
            {{ __('Some cookies are essential for the site to operate correctly and cannot be disabled.') }}
            {{ __('In this window you can manage your cookie preferences.') }}
        </p>

        <div class="bss-cookie-prefs__list">
            @foreach($cookieCategories as $category)
                <div
                    class="bss-cookie-prefs__item{{ $loop->first ? ' is-open' : '' }}"
                    data-bss-cookie-item
                    data-cookie-category="{{ $category['id'] }}"
                >
                    <div class="bss-cookie-prefs__row">
                        <button
                            type="button"
                            class="bss-cookie-prefs__toggle-btn"
                            data-bss-cookie-accordion
                            aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="bss-cookie-prefs__chevron" aria-hidden="true"></span>
                            <span class="bss-cookie-prefs__item-title">{{ __($category['title']) }}</span>
                        </button>

                        @if($category['required'])
                            <span class="bss-cookie-prefs__always">{{ __('Always allowed') }}</span>
                        @else
                            <label class="bss-cookie-switch">
                                <input
                                    type="checkbox"
                                    data-bss-cookie-switch
                                    data-category="{{ $category['id'] }}"
                                >
                                <span class="bss-cookie-switch__ui" aria-hidden="true"></span>
                                <span class="visually-hidden">{{ __('Enable :name', ['name' => __($category['title'])]) }}</span>
                            </label>
                        @endif
                    </div>

                    <div class="bss-cookie-prefs__body" @unless($loop->first) hidden @endunless>
                        <p>{{ __($category['description']) }}</p>
                        <p class="bss-cookie-prefs__details">{{ __($category['details']) }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="bss-cookie-prefs__foot">
            <button type="button" class="bss-cookie-prefs__close" data-bss-cookie-close>
                {{ __('Close') }}
            </button>
            <button type="button" class="bss-cookie-prefs__btn" data-bss-cookie-save>
                {{ __('Save preferences') }}
            </button>
        </div>
    </div>
</div>
