<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

/**
 * The public site header: logo label, main menu and the History dropdown.
 *
 * Links point at named routes when they exist and fall back to "#" until
 * the page is built, so a new page lights up in the menu as soon as its
 * route is registered under the name listed here.
 *
 * An item is active on its own page and on every page below it: the
 * routes named "{route}.*" (races.season, races.show, cast.driver, ...).
 * Its own page is marked aria-current="page", a page below it "true".
 */
class SiteHeader extends Component
{
    /**
     * @var list<array{label: string, icon: string, route: string}>
     */
    private const array MAIN_ITEMS = [
        ['label' => 'Leaderboard', 'icon' => 'leaderboard', 'route' => 'leaderboard'],
        ['label' => 'Cast', 'icon' => 'cast', 'route' => 'cast'],
        ['label' => 'Stamp Book', 'icon' => 'stamp-book', 'route' => 'stamp-book'],
        ['label' => 'Races', 'icon' => 'races', 'route' => 'races'],
        ['label' => 'About', 'icon' => 'about', 'route' => 'about'],
    ];

    /**
     * @var list<array{label: string, route: string}>
     */
    private const array HISTORY_ITEMS = [
        ['label' => 'History', 'route' => 'history'],
        ['label' => 'The Oofies', 'route' => 'oofies'],
        ['label' => 'Hall of Fame and Shame', 'route' => 'hall-of-fame-and-shame'],
    ];

    /**
     * The main menu items, History excluded.
     *
     * @return list<array{label: string, icon: HtmlString, url: string, active: bool, current: 'page'|'true'|null}>
     */
    public function mainItems(): array
    {
        return array_map(fn (array $item): array => [
            'label' => $item['label'],
            'icon' => $this->icon($item['icon']),
            'url' => $this->urlFor($item['route']),
            'active' => $this->isActive($item['route']),
            'current' => $this->ariaCurrent($item['route']),
        ], self::MAIN_ITEMS);
    }

    /**
     * The links under History.
     *
     * @return list<array{label: string, url: string, active: bool, current: 'page'|'true'|null}>
     */
    public function historyItems(): array
    {
        return array_map(fn (array $item): array => [
            'label' => $item['label'],
            'url' => $this->urlFor($item['route']),
            'active' => $this->isActive($item['route']),
            'current' => $this->ariaCurrent($item['route']),
        ], self::HISTORY_ITEMS);
    }

    /**
     * Whether the current page is one of the History pages or below one.
     */
    public function isHistoryActive(): bool
    {
        return collect(self::HISTORY_ITEMS)->contains(fn (array $item): bool => $this->isActive($item['route']));
    }

    /**
     * An icon's SVG markup, inlined so it takes the link's text colour.
     */
    public function icon(string $name): HtmlString
    {
        $svg = trim(file_get_contents(resource_path("images/ui/icons/oof-icon-{$name}.svg")));

        $svg = preg_replace_callback('/<svg\b[^>]*>/', function (array $match): string {
            $openingTag = preg_replace('/\s(aria-hidden|focusable|class)="[^"]*"/', '', $match[0]);

            return str_replace('<svg', '<svg aria-hidden="true" focusable="false" class="site-header__icon"', $openingTag);
        }, $svg, 1);

        return new HtmlString($svg);
    }

    /**
     * Where the logo goes: the home page on "/" once the site is live,
     * before that its preview on /home ("/" is the holding page).
     */
    public function homeUrl(): string
    {
        return config('oof.site_live') ? route('home') : route('home-page');
    }

    public function render(): View
    {
        return view('components.site-header');
    }

    private function urlFor(string $routeName): string
    {
        return Route::has($routeName) ? route($routeName) : '#';
    }

    /**
     * Whether the current page is the item's own page or a page below it.
     */
    private function isActive(string $routeName): bool
    {
        return Route::has($routeName) && request()->routeIs($routeName, "{$routeName}.*");
    }

    /**
     * The aria-current value: "page" on the item's own page, "true" on a
     * page below it, none elsewhere.
     *
     * @return 'page'|'true'|null
     */
    private function ariaCurrent(string $routeName): ?string
    {
        if (! $this->isActive($routeName)) {
            return null;
        }

        return request()->routeIs($routeName) ? 'page' : 'true';
    }
}
