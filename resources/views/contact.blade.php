<x-layouts.site title="Contact · OOF!" class="contact-page">
    <div class="contact">
        <img
            src="{{ Vite::asset('resources/images/ui/footprints-race-gag.png') }}"
            alt=""
            aria-hidden="true"
            class="contact-footprints"
            width="1665"
            height="714"
        >

        <div class="contact-intro">
            <span class="contact-intro__eyebrow">Contact</span>
            <h1 class="contact-intro__title">Drop us a note.</h1>
            <p class="contact-intro__text">Did we get a number wrong? Got an idea we need to hear? Or did someone just go OOF and you have to tell somebody? Write to us. We read every note and reply by email.</p>
        </div>

        <div class="contact-panel">
            @if ($sent)
                <div class="contact-card contact-sent" role="status">
                    <x-tape size="medium" />
                    <span class="contact-sent__check" aria-hidden="true">✓</span>
                    <h2 class="contact-sent__title">Thanks, it's in the post.</h2>
                    <p class="contact-sent__text">Your message has been sent. We'll reply to the email address you gave us.</p>
                    <a href="{{ route('home') }}" class="contact-link contact-sent__link">Back to the home page →</a>
                </div>
            @else
                <form method="POST" action="{{ route('contact.store') }}" class="contact-card contact-form" novalidate>
                    <x-tape size="medium" />
                    @csrf

                    @error('form')
                        <p class="contact-form__error" role="alert">{{ $message }}</p>
                    @enderror

                    <label class="contact-field">
                        <span class="contact-field__label">Email</span>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.com"
                            autocomplete="email"
                            required
                            class="contact-field__input"
                            @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror
                        >
                        @error('email')
                            <span id="contact-email-error" class="contact-field__error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="contact-field">
                        <span class="contact-field__label">Topic</span>
                        <span class="contact-field__select">
                            <select
                                name="topic"
                                class="contact-field__input"
                                @error('topic') aria-invalid="true" aria-describedby="contact-topic-error" @enderror
                            >
                                @foreach ($topics as $topic)
                                    <option value="{{ $topic->value }}" @selected(old('topic', \App\Enums\ContactTopic::DataCorrection->value) === $topic->value)>{{ $topic->label() }}</option>
                                @endforeach
                            </select>
                            <span class="contact-field__caret" aria-hidden="true">▾</span>
                        </span>
                        @error('topic')
                            <span id="contact-topic-error" class="contact-field__error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="contact-field">
                        <span class="contact-field__label">Message</span>
                        <textarea
                            name="message"
                            rows="6"
                            maxlength="5000"
                            placeholder="Which round, what happened, what looks off?"
                            required
                            class="contact-field__input contact-field__input--textarea"
                            @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <span id="contact-message-error" class="contact-field__error">{{ $message }}</span>
                        @enderror
                    </label>

                    <label class="contact-field">
                        <span class="contact-field__label">Name <span class="contact-field__optional">(optional)</span></span>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="100"
                            autocomplete="name"
                            class="contact-field__input"
                            @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror
                        >
                        @error('name')
                            <span id="contact-name-error" class="contact-field__error">{{ $message }}</span>
                        @enderror
                    </label>

                    <div class="contact-turnstile" data-contact-turnstile data-sitekey="{{ $turnstileSiteKey }}">
                        <div class="contact-turnstile__badge">
                            <span class="contact-turnstile__check" aria-hidden="true">✓</span>
                            <span class="contact-turnstile__text">Protected by Cloudflare Turnstile</span>
                        </div>
                        <div class="contact-turnstile__widget" data-contact-turnstile-widget></div>
                        @error('cf-turnstile-response')
                            <span class="contact-field__error" role="alert">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="contact-actions">
                        <button type="submit" class="contact-button">Send message</button>
                        <span class="contact-actions__note">See our <a href="{{ route('privacy') }}" class="contact-link">privacy statement</a>.</span>
                    </div>
                </form>

                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=oofTurnstileReady" async defer></script>
            @endif
        </div>
    </div>
</x-layouts.site>
