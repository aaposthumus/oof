<?php

namespace App\View\Components;

use App\Support\CookieConsent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;

/**
 * The cookie banner ("A few cookies, no crumbs") on every public page.
 *
 * Only there when the site has analytics (a measurement id). It opens by
 * itself while the visitor has not chosen, and the footer's "Cookie
 * settings" link reopens it. resources/js/cookie-consent.js stores the
 * choice and loads the Google tag only after analytics are accepted.
 */
class CookieConsentBanner extends Component
{
    public readonly ?string $measurementId;

    public readonly ?string $choice;

    public readonly bool $needsChoice;

    public function __construct(Request $request, public readonly bool $holding = false)
    {
        $this->measurementId = CookieConsent::measurementId();
        $this->choice = CookieConsent::choice($request);
        $this->needsChoice = CookieConsent::needsChoice($request);
    }

    public function shouldRender(): bool
    {
        return $this->measurementId !== null;
    }

    public function render(): View
    {
        return view('components.cookie-consent-banner', [
            'cookie' => CookieConsent::COOKIE,
            'version' => CookieConsent::VERSION,
            'days' => CookieConsent::LIFETIME_DAYS,
        ]);
    }
}
