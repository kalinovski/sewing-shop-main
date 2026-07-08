@extends('layouts.app')

@section('title', 'Contact — ' . config('shop.name'))

@section('content')
    <section class="bss-contact-hero">
        <div class="bss-container bss-contact-hero__inner">
            <span class="bss-eyebrow">Contact</span>
            <h1 class="fr bss-contact-hero__title">Say hello</h1>
            <p class="bss-contact-hero__lead">Questions about a pattern, printing, or a collaboration? We'd love to hear from you.</p>
        </div>
    </section>

    <div class="bss-container bss-contact-layout">
        <div>
            <form action="#" method="post" class="bss-contact-form">
                @csrf
                <div class="bss-contact-form__row">
                    <div class="bss-contact-form__field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" placeholder="Your name" required>
                    </div>
                    <div class="bss-contact-form__field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="your@email.com" required>
                    </div>
                </div>
                <div class="bss-contact-form__field">
                    <label for="topic">Topic</label>
                    <select id="topic" name="topic">
                        @foreach(config('pages.contact.topics') as $topic)
                            <option>{{ $topic }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bss-contact-form__field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" rows="6" placeholder="How can we help?" required></textarea>
                </div>
                <button type="submit" class="bss-contact-form__submit">Send message</button>
            </form>
        </div>

        <aside class="bss-contact-aside">
            <div class="bss-contact-card">
                <div class="bss-contact-card__row">
                    <div class="bss-contact-card__icon bss-contact-card__icon--mail">
                        <i data-lucide="mail" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="bss-contact-card__label">Email us</div>
                        <a href="mailto:{{ config('pages.contact.email') }}" class="bss-contact-card__value">{{ config('pages.contact.email') }}</a>
                    </div>
                </div>
                <div class="bss-contact-card__row">
                    <div class="bss-contact-card__icon bss-contact-card__icon--clock">
                        <i data-lucide="clock" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="bss-contact-card__label">Response time</div>
                        <div class="bss-contact-card__value">{{ config('pages.contact.response_time') }}</div>
                    </div>
                </div>
            </div>

            <div class="bss-contact-social">
                <div class="bss-contact-social__label">Follow along</div>
                <div class="bss-contact-social__list">
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">IG</span>
                        <span>
                            <span class="bss-contact-social__name">Instagram</span>
                            <span class="bss-contact-social__handle">@beginnersewingstudio</span>
                        </span>
                        <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                    </a>
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">P</span>
                        <span>
                            <span class="bss-contact-social__name">Pinterest</span>
                            <span class="bss-contact-social__handle">Beginner Sewing Studio</span>
                        </span>
                        <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                    </a>
                    <a href="#" class="bss-contact-social__link">
                        <span class="bss-contact-social__badge">▶</span>
                        <span>
                            <span class="bss-contact-social__name">YouTube</span>
                            <span class="bss-contact-social__handle">Beginner Sewing Studio</span>
                        </span>
                        <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </aside>
    </div>
@endsection
