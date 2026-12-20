<div class="pb-form" id="contact-form">
    @if($s['heading'] !== '')<h2 class="pb-text__heading pb-text__heading--h2">{{ __($s['heading']) }}</h2>@endif
    @if($s['text'] !== '')<p class="pb-form__intro">{!! nl2br(e(__($s['text']))) !!}</p>@endif

    @if(session('contact_sent'))
        <div class="pb-form__sent" role="status">
            <i class="ph ph-check-circle" data-icon aria-hidden="true"></i>
            {{ __('Thank you! Your message has been sent. We’ll reply by email.') }}
        </div>
    @else
        <form action="{{ route('contact.send') }}" method="post" class="bss-contact-form">
            @csrf
            <input type="hidden" name="page" value="{{ $page->code ?? '' }}">
            <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
            <div class="pb-form__trap" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <div class="bss-contact-form__row">
                <div class="bss-contact-form__field">
                    <label for="{{ $blockId }}-name">{{ __('Name') }}</label>
                    <input type="text" id="{{ $blockId }}-name" name="name" value="{{ old('name') }}" placeholder="{{ __('Your name') }}" maxlength="120" required autocomplete="name">
                </div>
                <div class="bss-contact-form__field">
                    <label for="{{ $blockId }}-email">{{ __('Email') }}</label>
                    <input type="email" id="{{ $blockId }}-email" name="email" value="{{ old('email') }}" placeholder="{{ __('your@email.com') }}" maxlength="190" required autocomplete="email">
                </div>
            </div>
            @if($contacts['topics'])
                <div class="bss-contact-form__field">
                    <label for="{{ $blockId }}-topic">{{ __('Topic') }}</label>
                    <select id="{{ $blockId }}-topic" name="topic">
                        @foreach($contacts['topics'] as $topic)
                            <option value="{{ $topic }}" @selected(old('topic', request('topic')) === $topic)>{{ __($topic) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="bss-contact-form__field">
                <label for="{{ $blockId }}-message">{{ __('Message') }}</label>
                <textarea id="{{ $blockId }}-message" name="message" rows="6" placeholder="{{ __('How can we help?') }}" maxlength="5000" required>{{ old('message') }}</textarea>
            </div>
            @if($errors->any())
                <p class="pb-form__error" role="alert">{{ $errors->first() }}</p>
            @endif
            <button type="submit" class="bss-contact-form__submit">{{ __('Send message') }}</button>
        </form>
    @endif
</div>
