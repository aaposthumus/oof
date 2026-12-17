<?php

namespace App\View\Components;

use App\Support\CookieConsent;
use App\Support\SocialLinks;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;

/**
 * The public site footer: chequered finish, logo label, tagline,
 * disclaimer, social buttons and the legal links.
 *
 * Social links come from config/oof.php; legal links point at named
 * routes when they exist and fall back to "#" until the page is built.
 */
class SiteFooter extends Component
{
    /**
     * "Cookie settings" reopens the cookie banner; without JavaScript, or
     * without analytics (and so without a banner), it goes to the privacy
     * page's cookie section.
     *
     * @var list<array{label: string, route: string, fragment?: string, cookieSettings?: bool}>
     */
    private const array LEGAL_ITEMS = [
        ['label' => 'Contact', 'route' => 'contact'],
        ['label' => 'Privacy', 'route' => 'privacy'],
        ['label' => 'Cookie settings', 'route' => 'privacy', 'fragment' => 'cookies-and-your-choices', 'cookieSettings' => true],
    ];

    /**
     * The enabled social links, in configured order.
     *
     * @return list<array{key: string, label: string, url: string}>
     */
    public function socialLinks(): array
    {
        return array_map(
            fn (array $link): array => ['key' => $link['key'], 'label' => $link['label'], 'url' => $link['url']],
            SocialLinks::enabled(),
        );
    }

    /**
     * The links in the footer's bottom row.
     *
     * @return list<array{label: string, url: string, cookieSettings: bool}>
     */
    public function legalLinks(): array
    {
        return array_map(fn (array $item): array => [
            'label' => $item['label'],
            'url' => Route::has($item['route']) ? route($item['route']).(isset($item['fragment']) ? '#'.$item['fragment'] : '') : '#',
            'cookieSettings' => ($item['cookieSettings'] ?? false) && CookieConsent::analyticsEnabled(),
        ], self::LEGAL_ITEMS);
    }

    /**
     * Where the logo points: the holding page stays on "/" until launch,
     * so the real home page lives on /home before then.
     */
    public function homeUrl(): string
    {
        return config('oof.site_live') ? route('home') : route('home-page');
    }

    public function render(): View
    {
        return view('components.site-footer');
    }
}
