<?php

namespace Tests\Feature;

use App\View\Components\SiteHeader;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClassConstant;
use Tests\TestCase;

class SiteHeaderTest extends TestCase
{
    public function test_home_page_shows_the_menu_in_order(): void
    {
        config(['oof.site_live' => true]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeInOrder(['Leaderboard', 'Cast', 'Stamp Book', 'Races', 'About', 'History', 'The Oofies', 'Hall of Fame and Shame']);
        $response->assertSee('alt="OOF! home"', false);
        $response->assertSee('oof-label', false);
        $response->assertSee('aria-expanded="false"', false);
        $response->assertDontSee('aria-current="page"', false);
    }

    public function test_the_logo_goes_to_the_home_preview_before_launch_and_to_the_root_once_live(): void
    {
        config(['oof.site_live' => false]);

        $this->assertStringContainsString('<a href="'.url('/home').'" class="site-header__home">', Blade::render('<x-site-header />'));

        config(['oof.site_live' => true]);

        $this->assertStringContainsString('<a href="'.url('/').'" class="site-header__home">', Blade::render('<x-site-header />'));
    }

    public function test_menu_links_point_to_the_pages_that_exist(): void
    {
        $html = Blade::render('<x-site-header />');

        $this->assertStringContainsString('href="'.url('/about').'"', $html);
    }

    public function test_no_menu_item_links_to_a_hash_when_its_page_exists(): void
    {
        $html = Blade::render('<x-site-header />');
        $items = [...(new ReflectionClassConstant(SiteHeader::class, 'MAIN_ITEMS'))->getValue(), ...(new ReflectionClassConstant(SiteHeader::class, 'HISTORY_ITEMS'))->getValue()];

        foreach ($items as $item) {
            $link = '/<a\s+href="([^"]*)"[^>]*>(?:(?!<\/a>).)*?'.preg_quote($item['label'], '/').'/s';
            preg_match_all($link, $html, $matches);

            $this->assertNotEmpty($matches[1], "{$item['label']} is not a link.");

            foreach ($matches[1] as $href) {
                $this->assertSame(Route::has($item['route']), $href !== '#', "{$item['label']} links to {$href}.");
            }
        }
    }

    public function test_the_history_menu_links_to_its_three_pages_on_desktop_and_in_the_mobile_panel(): void
    {
        $html = Blade::render('<x-site-header />');

        foreach (['/history' => 'History', '/oofies' => 'The Oofies', '/hall-of-fame-and-shame' => 'Hall of Fame and Shame'] as $path => $label) {
            $this->assertSame(2, preg_match_all('/<a\s+href="'.preg_quote(url($path), '/').'"[^>]*>'.$label.'<\/a>/s', $html), "{$label} should link to {$path} twice.");
        }
    }

    public function test_the_main_menu_links_to_its_pages_on_desktop_and_in_the_mobile_panel(): void
    {
        $html = Blade::render('<x-site-header />');

        foreach (['/leaderboard' => 'Leaderboard', '/cast' => 'Cast', '/stamp-book' => 'Stamp Book', '/races' => 'Races', '/about' => 'About'] as $path => $label) {
            $this->assertSame(2, preg_match_all('/<a\s+href="'.preg_quote(url($path), '/').'"[^>]*>\s*<svg.*?<span>'.$label.'<\/span>/s', $html), "{$label} should link to {$path} twice.");
        }
    }

    public function test_every_menu_page_is_built_so_no_link_points_to_a_hash(): void
    {
        $html = Blade::render('<x-site-header />');

        $this->assertStringNotContainsString('href="#"', $html);
    }

    public function test_the_current_page_is_marked_active_and_linked_to_its_route(): void
    {
        $html = $this->headerOn('about');

        $this->assertStringContainsString('href="'.url('/about').'"', $html);
        $this->assertSeeInHtmlOrder(['class="site-header__link is-active"', 'aria-current="page"', 'About'], $html);
    }

    public function test_a_history_page_marks_the_history_button_active(): void
    {
        config(['oof.pages_visible' => true]);

        $response = $this->get('/oofies');

        $response->assertOk();
        $response->assertSeeInOrder(['site-header__link is-active', 'data-history-toggle'], false);
        $response->assertSee('href="'.url('/oofies').'"', false);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function pagesBelowAMenuItem(): array
    {
        return [
            'a Stamp Book season' => ['stamp-book.season', 'Stamp Book'],
            'a stamp page' => ['stamp-book.stamp', 'Stamp Book'],
            'a Races season' => ['races.season', 'Races'],
            'a race page' => ['races.show', 'Races'],
            'a driver page' => ['cast.driver', 'Cast'],
            'a Cast season' => ['cast.season', 'Cast'],
            'a Leaderboard season' => ['leaderboard.season', 'Leaderboard'],
        ];
    }

    #[DataProvider('pagesBelowAMenuItem')]
    public function test_a_menu_item_is_active_on_every_page_below_it(string $routeName, string $label): void
    {
        $html = $this->headerOn($routeName);

        $this->assertSame([$label, $label], $this->activeLabels($html));
        $this->assertSame(2, substr_count($html, 'aria-current="true"'));
        $this->assertStringNotContainsString('aria-current="page"', $html);
    }

    public function test_a_menu_item_on_its_own_page_is_the_current_page(): void
    {
        $html = $this->headerOn('stamp-book');

        $this->assertSame(['Stamp Book', 'Stamp Book'], $this->activeLabels($html));
        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
        $this->assertStringNotContainsString('aria-current="true"', $html);
    }

    public function test_a_page_below_a_history_item_marks_it_and_the_history_button_active(): void
    {
        Route::get('/test-oofies', fn (): string => '')->name('oofies');
        Route::get('/test-oofies/2025', fn (): string => '')->name('oofies.season');
        Route::getRoutes()->refreshNameLookups();

        $html = $this->headerOn('oofies.season');

        $this->assertSeeInHtmlOrder(['site-header__link is-active', 'data-history-toggle', 'site-header__dropdown-link is-active', 'aria-current="true"', 'The Oofies'], $html);
        $this->assertSeeInHtmlOrder(['site-header__panel-link is-active', 'History', 'site-header__panel-sublink is-active', 'aria-current="true"', 'The Oofies'], $html);
    }

    public function test_a_route_that_only_shares_a_prefix_is_not_below_the_item(): void
    {
        Route::get('/test-cast-iron', fn (): string => '')->name('castiron');
        Route::getRoutes()->refreshNameLookups();

        $this->assertSame([], $this->activeLabels($this->headerOn('castiron')));
    }

    public function test_icons_are_inlined_and_use_current_color(): void
    {
        $html = Blade::render('<x-site-header />');

        preg_match_all('/<svg\b[^>]*class="site-header__icon"[^>]*>/', $html, $openingTags);

        $this->assertCount(12, $openingTags[0]);
        $this->assertStringContainsString('stroke="currentColor"', $html);

        foreach ($openingTags[0] as $openingTag) {
            $this->assertSame(1, substr_count($openingTag, 'aria-hidden='));
        }
    }

    /**
     * The header as it renders on the page of the given route.
     */
    private function headerOn(string $routeName): string
    {
        $route = Route::getRoutes()->getByName($routeName);
        $this->assertNotNull($route, "No route named {$routeName}.");

        $request = request();
        $request->setRouteResolver(fn () => $route);

        return Blade::render('<x-site-header />');
    }

    /**
     * The labels of the active main-menu links: desktop menu first, then the mobile panel.
     *
     * @return list<string>
     */
    private function activeLabels(string $html): array
    {
        preg_match_all('/class="site-header__(?:panel-)?link is-active"[^>]*>.*?<span>([^<]+)<\/span>/s', $html, $matches);

        return $matches[1];
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertSeeInHtmlOrder(array $needles, string $html): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $position = strpos($html, $needle, $offset);
            $this->assertNotFalse($position, "Missing, or out of order: {$needle}");
            $offset = $position + strlen($needle);
        }
    }
}
