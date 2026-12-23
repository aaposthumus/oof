{{--
    The cookie banner: a taped card over the page (a sheet from the bottom
    on mobile) with a switch per category. cookie-consent.js opens it as a
    modal dialog when data-consent-required is set or "Cookie settings" is
    used, and keeps the choice in the {{ $cookie }} cookie.
--}}
<dialog
    class="cookie-consent"
    aria-labelledby="cookie-consent-title"
    aria-describedby="cookie-consent-intro"
    data-cookie-consent
    data-measurement-id="{{ $measurementId }}"
    data-consent-cookie="{{ $cookie }}"
    data-consent-version="{{ $version }}"
    data-consent-days="{{ $days }}"
    data-consent-choice="{{ $choice }}"
    tabindex="-1"
    @if ($needsChoice) data-consent-required @endif
>
    <span class="cookie-consent__tape" aria-hidden="true"></span>

    <form method="dialog" class="cookie-consent__card" data-consent-form>
        <button type="button" class="cookie-consent__close" aria-label="Close cookie settings" data-consent-close hidden>
            <span aria-hidden="true">×</span>
        </button>

        <div class="cookie-consent__head">
            <h2 id="cookie-consent-title" class="cookie-consent__title">A few cookies, no crumbs</h2>
            <p id="cookie-consent-intro" class="cookie-consent__intro">Necessary cookies keep the site working. Analytics cookies tell us which pages get read. You choose. <a href="{{ route('privacy') }}" class="cookie-consent__link"{!! $holding ? ' data-popup-open="privacy"' : '' !!}>Privacy statement</a></p>
        </div>

        <fieldset class="cookie-consent__categories">
            <legend class="sr-only">Cookie categories</legend>

            <div class="cookie-consent__category">
                <span class="cookie-consent__text">
                    <span id="cookie-consent-necessary" class="cookie-consent__label">Necessary</span>
                    <span class="cookie-consent__note">Always on</span>
                    <span id="cookie-consent-necessary-detail" class="cookie-consent__detail" data-consent-detail hidden>Session and security cookies keep the site and the contact form working. {{ $cookie }} remembers this choice for 12 months.</span>
                </span>
                <input type="checkbox" role="switch" class="cookie-consent__switch" checked disabled aria-labelledby="cookie-consent-necessary" aria-describedby="cookie-consent-necessary-detail">
            </div>

            <label class="cookie-consent__category" for="cookie-consent-analytics">
                <span class="cookie-consent__text">
                    <span class="cookie-consent__label">Analytics</span>
                    <span class="cookie-consent__note">Which pages get read, via Google Analytics</span>
                    <span id="cookie-consent-analytics-detail" class="cookie-consent__detail" data-consent-detail hidden>Google Analytics sets _ga and _ga_… for up to 12 months. Nothing goes to Google until you switch this on; switching it off deletes them.</span>
                </span>
                <input type="checkbox" role="switch" id="cookie-consent-analytics" class="cookie-consent__switch" aria-describedby="cookie-consent-analytics-detail" data-consent-analytics>
            </label>
        </fieldset>

        <div class="cookie-consent__actions">
            <button type="button" class="cookie-consent__button cookie-consent__button--accept" data-consent-accept>Accept all</button>
            <button type="button" class="cookie-consent__button cookie-consent__button--necessary" data-consent-necessary>Necessary only</button>
            <button type="button" class="cookie-consent__button cookie-consent__button--save" data-consent-save hidden>Save my choice</button>
            <button type="button" class="cookie-consent__settings" aria-expanded="false" data-consent-settings>Settings</button>
        </div>
    </form>
</dialog>
