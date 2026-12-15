<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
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

    public function test_pages_without_a_route_link_to_a_hash(): void
    {
        $html = Blade::render('<x-site-header />');

        $this->assertStringContainsString('href="#"', $html);
    }

    public function test_the_current_page_is_marked_active_and_linked_to_its_route(): void
    {
        Route::get('/test-leaderboard', fn (): string => Blade::render('<x-site-header />'))->name('leaderboard');
        Route::getRoutes()->refreshNameLookups();

        $response = $this->get('/test-leaderboard');

        $response->assertOk();
        $response->assertSee('href="'.url('/test-leaderboard').'"', false);
        $response->assertSeeInOrder(['class="site-header__link is-active"', 'aria-current="page"', 'Leaderboard'], false);
    }

    public function test_a_history_page_marks_the_history_button_active(): void
    {
        Route::get('/test-oofies', fn (): string => Blade::render('<x-site-header />'))->name('oofies');
        Route::getRoutes()->refreshNameLookups();

        $response = $this->get('/test-oofies');

        $response->assertOk();
        $response->assertSeeInOrder(['site-header__link is-active', 'data-history-toggle'], false);
        $response->assertSee('href="'.url('/test-oofies').'"', false);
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
}
