@extends('account.layout')

@section('title', __('Settings') . ' — ' . config('shop.name'))

@section('account')
    <div class="st-account__settings">
        <section class="st-panel" aria-labelledby="profile-title">
            <h2 id="profile-title">{{ __('Your details') }}</h2>
            <form method="post" action="{{ route('account.profile') }}" class="st-form" novalidate>
                @csrf
                @method('PUT')
                <x-form-field name="name" label="Your name" :value="auth()->user()->name" autocomplete="name" required />
                <x-form-field name="email" label="Email" type="email" :value="auth()->user()->email" autocomplete="email" required />
                <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Save details') }}</button>
            </form>
        </section>

        <section class="st-panel" aria-labelledby="language-title">
            <h2 id="language-title">{{ __('Language') }}</h2>
            <form method="post" action="{{ route('account.language') }}" class="st-form" data-st-lang-form>
                @csrf
                @method('PUT')
                <p>{{ __('Our emails to you are written in this language, and the shop offers it when you open a page in another one.') }}</p>
                @php($mine = auth()->user()->locale ?? \App\Support\Locales::current())
                <label class="st-select">
                    <span>{{ __('Language') }}</span>
                    <select name="locale" autocomplete="off">
                        @foreach(\App\Support\Locales::all() as $code => $native)
                            <option value="{{ $code }}" lang="{{ $code }}" @selected($code === $mine)>{{ $native }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Save language') }}</button>
            </form>
        </section>

        <section class="st-panel" aria-labelledby="newsletter-title">
            <h2 id="newsletter-title">{{ __('Newsletter') }}</h2>
            <form method="post" action="{{ route('account.newsletter') }}" class="st-newspref">
                @csrf
                @method('PUT')
                @if($subscriber?->isActive())
                    <p><strong>{{ __('You are subscribed.') }}</strong> {{ __('We send new patterns and tips to :email about once a week.', ['email' => auth()->user()->email]) }}</p>
                    <input type="hidden" name="subscribe" value="0">
                    <button type="submit" class="st-btn st-btn--ghost st-btn--lg">{{ __('Unsubscribe') }}</button>
                @elseif($subscriber?->status === \App\Models\NewsletterSubscriber::PENDING)
                    <p><strong>{{ __('Waiting for your confirmation.') }}</strong> {{ __('We sent a letter to :email — press the button in it.', ['email' => auth()->user()->email]) }}</p>
                    <input type="hidden" name="subscribe" value="1">
                    <button type="submit" class="st-btn st-btn--ghost st-btn--lg">{{ __('Send the letter again') }}</button>
                @else
                    <p>{{ __('Get new patterns, gentle tutorials and a free pattern as a thank-you. About once a week, never spam.') }}</p>
                    <input type="hidden" name="subscribe" value="1">
                    <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Subscribe') }}</button>
                @endif
            </form>
        </section>

        <section class="st-panel" aria-labelledby="password-title">
            <h2 id="password-title">{{ __('Change password') }}</h2>
            <form method="post" action="{{ route('account.password') }}" class="st-form" novalidate>
                @csrf
                @method('PUT')
                <x-form-field name="current_password" id="f-current-password" label="Current password" type="password" bag="password" autocomplete="current-password" required />
                <x-form-field name="password" id="f-new-password" label="New password" type="password" bag="password" autocomplete="new-password" hint="At least 8 characters." required />
                <x-form-field name="password_confirmation" id="f-new-password2" label="Repeat new password" type="password" bag="password" autocomplete="new-password" required />
                <button type="submit" class="st-btn st-btn--dark st-btn--lg">{{ __('Change password') }}</button>
            </form>
        </section>
    </div>
@endsection
