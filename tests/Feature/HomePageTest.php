<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_before_launch_root_shows_the_holding_page_whether_or_not_pages_are_visible(): void
    {
        foreach ([false, true] as $pagesVisible) {
            config(['oof.site_live' => false, 'oof.pages_visible' => $pagesVisible]);

            $response = $this->get('/');

            $response->assertOk();
            $response->assertSee("Something's being glued together.", false);
            $response->assertDontSee('data-home-placeholder', false);
        }
    }

    public function test_before_launch_home_shows_the_home_page_when_pages_are_visible(): void
    {
        config(['oof.site_live' => false, 'oof.pages_visible' => true]);

        $response = $this->get('/home');

        $response->assertOk();
        $response->assertSee('data-home-placeholder', false);
        $response->assertSee('data-site-header', false);
        $response->assertSee('<a href="'.url('/home').'" class="site-header__home">', false);
    }

    public function test_before_launch_home_redirects_to_the_holding_page_when_pages_are_hidden(): void
    {
        config(['oof.site_live' => false, 'oof.pages_visible' => false]);

        $this->get('/home')->assertRedirect(route('home'));
    }

    public function test_once_live_root_shows_the_home_page_and_home_redirects_to_root(): void
    {
        foreach ([false, true] as $pagesVisible) {
            config(['oof.site_live' => true, 'oof.pages_visible' => $pagesVisible]);

            $response = $this->get('/');

            $response->assertOk();
            $response->assertSee('data-home-placeholder', false);
            $response->assertSee('<a href="'.url('/').'" class="site-header__home">', false);
            $response->assertDontSee('The box opens in');

            $this->get('/home')->assertRedirect(url('/'));
        }
    }
}
