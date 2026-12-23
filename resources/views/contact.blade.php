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

        @include('contact.content', ['popup' => false])
    </div>

    @unless ($sent)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=oofTurnstileReady" async defer></script>
    @endunless
</x-layouts.site>
