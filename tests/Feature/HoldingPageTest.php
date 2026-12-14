<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Tests\TestCase;

class HoldingPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'oof.site_live' => false,
            'oof.reveal_at' => '2027-02-25 18:00',
            'oof.reveal_timezone' => 'Europe/Amsterdam',
        ]);
    }

    public function test_home_shows_the_holding_page_without_the_header_until_the_site_is_live(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 12:00', 'UTC'));

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<title>OOF! · Coming February 2027</title>', false);
        $response->assertSee("Something's being glued together.", false);
        $response->assertSeeInOrder(['theoofone.com · </span>coming February 2027', 'The reveal'], false);
        $response->assertSee('The reveal · 25 February 2027');
        $response->assertSee('The box opens in');
        $response->assertSee('class="holding-disc__label"', false);
        $response->assertSee('alt="OOF!"', false);
        $response->assertDontSee('data-site-header', false);
        $response->assertSee('<footer class="site-footer">', false);
    }

    public function test_home_shows_the_welcome_page_with_the_header_once_the_site_is_live(): void
    {
        config(['oof.site_live' => true]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-site-header', false);
        $response->assertDontSee('The box opens in');
    }

    public function test_the_countdown_is_rendered_on_the_server(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-24 16:59:30', 'Europe/Amsterdam'));

        $response = $this->get('/');

        $response->assertSee('data-reveal-at="2027-02-25T18:00:00+01:00"', false);
        $response->assertSeeInOrder([
            'data-countdown-days>1<', 'days',
            'data-countdown-hours>01<', 'hours',
            'data-countdown-minutes>00<', 'min',
            'data-countdown-seconds>30<', 'sec',
        ], false);
    }

    public function test_the_box_is_open_from_the_reveal_onwards(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-25 18:00', 'Europe/Amsterdam'));

        $response = $this->get('/');

        $response->assertSee('The box is open');
        $response->assertDontSee('The box opens in');
        $response->assertDontSee('data-countdown-tiles', false);
        $response->assertSee('peek through the gaps in the meantime');
    }

    public function test_the_reveal_moment_and_date_come_from_config(): void
    {
        config(['oof.reveal_at' => '2027-03-01 09:00', 'oof.reveal_timezone' => 'UTC']);
        $this->travelTo(CarbonImmutable::parse('2027-02-01 00:00', 'UTC'));

        $response = $this->get('/');

        $response->assertSee('The reveal · 1 March 2027');
        $response->assertSee('data-reveal-at="2027-03-01T09:00:00+00:00"', false);
        $response->assertSee('data-countdown-days>28<', false);
    }

    public function test_social_buttons_show_enabled_networks_with_their_handles(): void
    {
        config(['oof.social_links' => [
            ['label' => 'Instagram', 'url' => 'https://www.instagram.com/oof.one', 'handle' => '@oof.one', 'enabled' => true],
            ['label' => 'Facebook', 'url' => 'https://www.facebook.com/theoofone', 'handle' => '/theoofone', 'enabled' => false],
            ['label' => 'TikTok', 'url' => '#', 'handle' => '', 'enabled' => true],
            ['label' => 'X', 'url' => '#', 'handle' => '', 'enabled' => false],
            ['label' => 'Threads', 'url' => 'https://www.threads.net/@oof.one', 'handle' => '@oof.one', 'enabled' => true],
        ]]);

        $content = $this->get('/')->getContent();

        preg_match_all('/<a\s[^>]*class="holding-social__button[^"]*"[^>]*>.*?<\/a>/s', $content, $buttons);

        $this->assertCount(3, $buttons[0]);
        [$instagram, $tiktok, $threads] = $buttons[0];

        $this->assertStringContainsString('holding-social__button--instagram', $instagram);
        $this->assertStringContainsString('>Instagram<', $instagram);
        $this->assertStringContainsString('>@oof.one<', $instagram);
        $this->assertStringContainsString('>TikTok<', $tiktok);
        $this->assertStringNotContainsString('holding-social__handle', $tiktok);
        $this->assertStringContainsString('>Threads<', $threads);

        foreach ($buttons[0] as $button) {
            $this->assertStringContainsString('target="_blank"', $button);
            $this->assertStringContainsString('rel="noopener"', $button);
        }
    }
}
