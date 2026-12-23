<?php

namespace App\Support;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The pre-launch holding page. Contact and Privacy are popups on it, so
 * nobody gets from here to a page with the main menu; "/contact" and
 * "/privacy" are this page with that popup open.
 */
class HoldingPage
{
    public function __construct(
        private readonly ContactForm $contactForm,
        private readonly PrivacyStatement $privacyStatement,
    ) {}

    /**
     * @param  'contact'|'privacy'|null  $popup  The popup that is open on arrival.
     */
    public function view(Request $request, ?string $popup = null): View
    {
        return view('holding', [
            'countdown' => RevealCountdown::fromConfig(),
            'socialLinks' => SocialLinks::enabled(),
            'popup' => $popup,
            ...$this->contactForm->data($request),
            ...$this->privacyStatement->data(),
        ]);
    }
}
