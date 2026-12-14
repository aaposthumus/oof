<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SiteFooterTest extends TestCase
{
    public function test_home_page_shows_the_footer(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<footer class="site-footer">', false);
        $response->assertSee('alt="OOF!"', false);
        $response->assertSee('collected with love, glued a little crooked');
        $response->assertSee('&copy;&nbsp;'.now()->year.' theoofone.com', false);
        $response->assertSeeInOrder(['Contact', 'Privacy', 'Cookie settings']);
    }

    public function test_only_enabled_social_links_are_shown(): void
    {
        $html = Blade::render('<x-site-footer />');

        $this->assertStringContainsString('href="https://www.instagram.com/oof.one"', $html);
        $this->assertStringNotContainsString('facebook.com', $html);
        $this->assertStringNotContainsString('threads.net', $html);
        $this->assertStringNotContainsString('TikTok', $html);
        $this->assertSame(1, substr_count($html, 'class="site-footer__social-link"'));
    }

    public function test_enabled_social_links_keep_their_configured_order_and_open_in_a_new_tab(): void
    {
        config(['oof.social_links' => [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'enabled' => true],
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/theoofone', 'enabled' => false],
            ['label' => 'TikTok', 'url' => '#', 'enabled' => true],
            ['label' => 'X', 'url' => '#', 'enabled' => false],
            ['label' => 'Threads', 'url' => 'https://www.threads.net/@oof.one', 'enabled' => true],
        ]]);

        $html = Blade::render('<x-site-footer />');

        preg_match_all('/<a [^>]*class="site-footer__social-link"[^>]*>([^<]+)<\/a>/', $html, $links);

        $this->assertSame(['Instagram', 'TikTok', 'Threads'], $links[1]);

        foreach ($links[0] as $link) {
            $this->assertStringContainsString('target="_blank"', $link);
            $this->assertStringContainsString('rel="noopener"', $link);
        }
    }

    public function test_no_social_list_when_every_link_is_disabled(): void
    {
        config(['oof.social_links' => [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'enabled' => false],
        ]]);

        $this->assertStringNotContainsString('site-footer__social', Blade::render('<x-site-footer />'));
    }

    public function test_legal_links_use_named_routes_when_they_exist(): void
    {
        $html = Blade::render('<x-site-footer />');

        $this->assertStringContainsString('href="'.url('/privacy').'" class="site-footer__legal-link">Privacy', $html);
        $this->assertStringContainsString('href="#" class="site-footer__legal-link">Contact', $html);
        $this->assertStringContainsString('href="#" class="site-footer__legal-link">Cookie settings', $html);

        Route::get('/test-contact', fn (): string => 'contact')->name('contact');
        Route::getRoutes()->refreshNameLookups();

        $this->assertStringContainsString(
            'href="'.url('/test-contact').'" class="site-footer__legal-link">Contact',
            Blade::render('<x-site-footer />'),
        );
    }
}
