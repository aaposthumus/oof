<?php

namespace Tests\Feature;

use Tests\TestCase;

class AboutPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['oof.site_live' => false, 'oof.pages_visible' => true]);
    }

    public function test_before_launch_the_about_page_sends_visitors_to_the_holding_page_unless_pages_are_visible(): void
    {
        config(['oof.pages_visible' => false]);

        $this->get('/about')->assertRedirect(route('home'));

        config(['oof.pages_visible' => true]);

        $this->get('/about')->assertOk()->assertSee('A Formula One season, collected in stamps.');
    }

    public function test_once_the_site_is_live_the_about_page_shows_whether_or_not_pages_are_visible(): void
    {
        config(['oof.site_live' => true, 'oof.pages_visible' => false]);

        $this->get('/about')->assertOk()->assertSee('A Formula One season, collected in stamps.');
    }

    public function test_the_about_page_has_the_header_footer_and_sections_once_the_site_is_live(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSee('<title>About · OOF!</title>', false);
        $response->assertSee('data-site-header', false);
        $response->assertSee('<footer class="site-footer">', false);
        $response->assertSeeInOrder(['class="site-header__link is-active"', 'aria-current="page"', 'About'], false);
        $response->assertSee('A Formula One season, collected in stamps.');
        $response->assertSee('footprints-race-gag', false);
        $response->assertSee('oof-label', false);
        $response->assertSeeInOrder(['How it works', 'Only oofs score.', 'Follow along', 'Credits', 'Disclaimer']);
        $response->assertSee("Once a session's results are final, the race data decides which drivers earn which stamps. Nobody picks them by hand.");
        $response->assertSee('F1 and related marks are trademarks of Formula One Licensing B.V.');
        $response->assertSee('href="'.route('contact').'" class="about-link about-closing__link">Get in touch →</a>', false);
        $response->assertDontSee('placeholder', false);
        $response->assertSee('class="tape tape--large"', false);
        $this->assertSame(4, substr_count($response->getContent(), 'class="tape tape--small"'));
    }

    public function test_the_points_per_tier_come_from_the_engine_config(): void
    {
        config(['achievements.points.tiers' => ['bronze' => 11, 'silver' => 22, 'gold' => 33, 'platinum' => 44]]);

        $content = $this->get(route('about'))->assertOk()->getContent();

        preg_match_all('/<tr class="about-points__row" data-tier="(\w+)">.*?<td class="about-points__value">(\d+)<\/td>/s', $content, $rows);

        $this->assertSame(['bronze', 'silver', 'gold', 'platinum'], $rows[1]);
        $this->assertSame(['11', '22', '33', '44'], $rows[2]);
        $this->assertStringContainsString('Base points per OOF stamp', $content);
        $this->assertStringContainsString('Getting lapped in a top car counts double. Breaking down in a backmarker counts half.', $content);
        $this->assertStringContainsString('Every penalty counts, every time.', $content);
    }

    public function test_only_enabled_social_channels_show_with_their_handles(): void
    {
        config(['oof.social_links' => [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'handle' => '@oof.one', 'enabled' => true],
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/theoofone', 'handle' => '/theoofone', 'enabled' => false],
            ['label' => 'TikTok', 'url' => '#', 'handle' => '', 'enabled' => false],
            ['label' => 'Threads', 'url' => 'https://www.threads.net/@oof.one', 'handle' => '@oof.one', 'enabled' => true],
            ['label' => 'YouTube', 'url' => '#', 'handle' => '', 'enabled' => false],
        ]]);

        $content = $this->get(route('about'))->assertOk()->getContent();

        preg_match_all('/<a href="([^"]+)" class="about-follow__link"[^>]*>\s*<span class="about-follow__name">([^<]+)<\/span>\s*<span class="about-follow__handle">([^<]+)<\/span>/', $content, $links);

        $this->assertSame(['https://www.instagram.com/oof.one', 'https://www.threads.net/@oof.one'], $links[1]);
        $this->assertSame(['Instagram', 'Threads'], $links[2]);
        $this->assertSame(['@oof.one', '@oof.one'], $links[3]);
        $this->assertStringNotContainsString('/theoofone', $content);
    }

    public function test_follow_along_is_left_out_when_no_channel_is_enabled(): void
    {
        config(['oof.social_links' => [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'handle' => '@oof.one', 'enabled' => false],
        ]]);

        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertDontSee('Follow along');
        $response->assertSee('about-more--credits-only', false);
    }

    public function test_the_credits_name_each_source_with_its_licence(): void
    {
        $response = $this->get(route('about'));

        $response->assertSeeInOrder(['OpenF1', 'href="https://creativecommons.org/licenses/by-nc-sa/4.0/"', 'CC BY-NC-SA 4.0'], false);
        $response->assertSeeInOrder(['Jolpica-F1', 'href="https://creativecommons.org/licenses/by-nc-sa/4.0/"', 'CC BY-NC-SA 4.0'], false);
        $response->assertSeeInOrder(['MET Norway', 'Data from MET Norway', 'href="https://creativecommons.org/licenses/by/4.0/"', 'CC BY 4.0'], false);
        $response->assertSeeInOrder(['bacinger/f1-circuits', 'MIT licence'], false);
        $response->assertSeeInOrder(['ARIS dataset', 'MIT licence'], false);
        $response->assertSee('Pirelli');
    }
}
