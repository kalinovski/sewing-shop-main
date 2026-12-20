@extends('layouts.app')

@section('title', ($page?->meta_title ?: __('Contact')) . ' — ' . config('shop.name'))
@if($page?->meta_description)
    @section('meta_description', $page->meta_description)
@endif

@section('content')
    <section class="bss-contact-hero">
        <div class="bss-container bss-contact-hero__inner">
            <span class="bss-eyebrow">{{ __('Contact') }}</span>
            <h1 class="fr bss-contact-hero__title">{{ __('Say hello') }}</h1>
            <p class="bss-contact-hero__lead">{{ __('Questions about a pattern, printing, or a collaboration? We\'d love to hear from you.') }}</p>
        </div>
    </section>

    <div class="bss-container bss-contact-layout">
        <div>
            <form action="#" method="post" class="bss-contact-form">
                @csrf
                <div class="bss-contact-form__row">
                    <div class="bss-contact-form__field">
                        <label for="name">{{ __('Name') }}</label>
                        <input type="text" id="name" name="name" placeholder="{{ __('Your name') }}" required>
                    </div>
                    <div class="bss-contact-form__field">
                        <label for="email">{{ __('Email') }}</label>
                        <input type="email" id="email" name="email" placeholder="{{ __('your@email.com') }}" required>
                    </div>
                </div>
                <div class="bss-contact-form__field">
                    <label for="topic">{{ __('Topic') }}</label>
                    <select id="topic" name="topic">
                        @foreach(config('pages.contact.topics') as $topic)
                            <option>{{ __($topic) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bss-contact-form__field">
                    <label for="message">{{ __('Message') }}</label>
                    <textarea id="message" name="message" rows="6" placeholder="{{ __('How can we help?') }}" required></textarea>
                </div>
                <button type="submit" class="bss-contact-form__submit">{{ __('Send message') }}</button>
            </form>
        </div>

        <aside class="bss-contact-aside">
            <div class="bss-contact-card">
                <div class="bss-contact-card__row">
                    <div class="bss-contact-card__icon bss-contact-card__icon--mail">
                        <i class="ph ph-envelope-simple" data-icon aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="bss-contact-card__label">{{ __('Email us') }}</div>
                        <a href="mailto:{{ config('pages.contact.email') }}" class="bss-contact-card__value">{{ config('pages.contact.email') }}</a>
                    </div>
                </div>
                <div class="bss-contact-card__row">
                    <div class="bss-contact-card__icon bss-contact-card__icon--clock">
                        <i class="ph ph-clock" data-icon aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="bss-contact-card__label">{{ __('Response time') }}</div>
                        <div class="bss-contact-card__value">{{ __(config('pages.contact.response_time')) }}</div>
                    </div>
                </div>
            </div>

            <div class="bss-contact-social">
                <div class="bss-contact-social__label">{{ __('Follow along') }}</div>
                <div class="bss-contact-social__list">
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">IG</span>
                        <span>
                            <span class="bss-contact-social__name">Instagram</span>
                            <span class="bss-contact-social__handle">@beginnersewingstudio</span>
                        </span>
                        <i class="ph ph-arrow-up-right" data-icon aria-hidden="true"></i>
                    </a>
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">P</span>
                        <span>
                            <span class="bss-contact-social__name">Pinterest</span>
                            <span class="bss-contact-social__handle">Beginner Sewing Studio</span>
                        </span>
                        <i class="ph ph-arrow-up-right" data-icon aria-hidden="true"></i>
                    </a>
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">▶</span>
                        <span>
                            <span class="bss-contact-social__name">YouTube</span>
                            <span class="bss-contact-social__handle">Beginner Sewing Studio</span>
                        </span>
                        <i class="ph ph-arrow-up-right" data-icon aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </aside>
    </div>
@endsection
