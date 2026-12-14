<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'oof.privacy.owner_name' => '',
            'oof.privacy.updated_at' => '2026-12-14',
            'oof.analytics.enabled' => false,
        ]);
    }

    public function test_the_privacy_page_has_the_header_footer_title_and_numbered_sections(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertOk();
        $response->assertSee('<title>Privacy · OOF!</title>', false);
        $response->assertSee('data-site-header', false);
        $response->assertSee('<footer class="site-footer">', false);
        $response->assertDontSee('aria-current="page"', false);
        $response->assertSee('What we keep, and why.');
        $response->assertSee('Last updated: 14 December 2026.');
        $response->assertSee('class="privacy-footprints"', false);
        $response->assertSee('footprints-race-gag', false);
        $response->assertSee('data-privacy-toc', false);
        $response->assertDontSee('aria-current="true"', false);
        $response->assertSeeInOrder([
            'href="#who-we-are"', 'href="#what-we-collect"', 'href="#why-we-collect-it"',
            'href="#how-long-we-keep-it"', 'href="#cookies-and-your-choices"', 'href="#questions"',
        ], false);
        $response->assertSeeInOrder([
            'id="who-we-are"', 'id="what-we-collect"', 'id="why-we-collect-it"',
            'id="how-long-we-keep-it"', 'id="cookies-and-your-choices"', 'id="questions"',
        ], false);
    }

    public function test_the_footer_links_to_the_privacy_page(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertSee('href="'.url('/privacy').'" class="site-footer__legal-link">Privacy', false);
    }

    public function test_without_analytics_the_page_lists_three_things_and_no_analytics(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertSee('Three things, and nothing else.');
        $response->assertSeeInOrder(['Server logs', 'Contact form', 'Cloudflare Turnstile']);
        $response->assertSeeInOrder(['Server logs', '14 days', 'Contact messages', 'Until answered, then 6 months', 'Turnstile', 'Not stored by us']);
        $response->assertSee('There are no analytics or advertising cookies.');
        $response->assertDontSee('Google Analytics');
        $response->assertDontSee('Analytics tell us which pages are useful.');
        $response->assertDontSee('Open cookie settings');
    }

    public function test_with_analytics_the_page_covers_google_analytics(): void
    {
        config(['oof.analytics.enabled' => true]);

        $response = $this->get(route('privacy'));

        $response->assertSee('Four things, and nothing else.');
        $response->assertSeeInOrder([
            'Server logs', 'Google Analytics', 'Which pages are read and for how long. Only loaded after you accept analytics cookies.',
            'Contact form', 'Cloudflare Turnstile',
        ]);
        $response->assertSee('Server logs keep the site running and safe.');
        $response->assertSeeInOrder(['Server logs keep the site running and safe.', 'Analytics tell us which pages are useful.', 'Contact form messages let us answer you.']);
        $response->assertSeeInOrder(['14 days', 'Google Analytics', '14 months', 'Contact messages']);
        $response->assertSee('Necessary cookies are always on. Analytics cookies are off until you switch them on, and you can change your choice at any time.');
        $response->assertDontSee('There are no analytics or advertising cookies.');
        $response->assertSee('<a href="#" class="privacy-button">Open cookie settings</a>', false);
    }

    public function test_who_we_are_without_an_owner_name(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertSeeInOrder([
            'theoofone.com is a non-commercial fan site.',
            'You can reach us through our <a href="#" class="privacy-text-link">contact form</a>.',
        ], false);
        $response->assertDontSee('run by');
        $response->assertDontSee('@theoofone.com');
    }

    public function test_who_we_are_with_an_owner_name(): void
    {
        config(['oof.privacy.owner_name' => 'Jane Doe']);

        $response = $this->get(route('privacy'));

        $response->assertSeeInOrder(['theoofone.com is a non-commercial fan site run by Jane Doe.', 'You can reach us through our'], false);
        $response->assertDontSee('non-commercial fan site.', false);
    }

    public function test_last_updated_comes_from_config(): void
    {
        config(['oof.privacy.updated_at' => '2027-03-05']);

        $this->get(route('privacy'))->assertSee('Last updated: 5 March 2027.');
    }

    public function test_the_contact_link_uses_the_contact_route_when_it_exists(): void
    {
        $response = $this->get(route('privacy'));

        $response->assertSee('<a href="#" class="privacy-text-link">contact form</a>', false);
        $response->assertSee('<a href="#" class="privacy-section__link">Go to the contact page →</a>', false);

        Route::get('/test-contact', fn (): string => 'contact')->name('contact');
        Route::getRoutes()->refreshNameLookups();

        $response = $this->get(route('privacy'));

        $response->assertSee('<a href="'.url('/test-contact').'" class="privacy-text-link">contact form</a>', false);
        $response->assertSee('<a href="'.url('/test-contact').'" class="privacy-section__link">Go to the contact page →</a>', false);
    }
}
