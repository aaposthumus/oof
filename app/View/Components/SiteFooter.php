<?php

namespace App\View\Components;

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
     * @var list<array{label: string, route: string|null}>
     */
    private const array LEGAL_ITEMS = [
        ['label' => 'Contact', 'route' => 'contact'],
        ['label' => 'Privacy', 'route' => 'privacy'],
        ['label' => 'Cookie settings', 'route' => null],
    ];

    /**
     * The enabled social links, in configured order.
     *
     * @return list<array{label: string, url: string}>
     */
    public function socialLinks(): array
    {
        return array_map(
            fn (array $link): array => ['label' => $link['label'], 'url' => $link['url']],
            SocialLinks::enabled(),
        );
    }

    /**
     * The links in the footer's bottom row.
     *
     * @return list<array{label: string, url: string}>
     */
    public function legalLinks(): array
    {
        return array_map(fn (array $item): array => [
            'label' => $item['label'],
            'url' => $item['route'] !== null && Route::has($item['route']) ? route($item['route']) : '#',
        ], self::LEGAL_ITEMS);
    }

    public function render(): View
    {
        return view('components.site-footer');
    }
}
