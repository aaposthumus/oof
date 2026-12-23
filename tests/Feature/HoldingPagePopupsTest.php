<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Support\Turnstile;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Contact and Privacy before and after launch: popups on the holding page
 * while config oof.site_live is off, pages of their own once it is on.
 */
class HoldingPagePopupsTest extends TestCase
{
    private const string ANALYTICS_ID = 'G-TEST12345';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'oof.site_live' => false,
            'oof.pages_visible' => false,
            'oof.contact_to' => 'hello@theoofone.test',
            'oof.analytics.measurement_id' => '',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);

        RateLimiter::clear('contact-form:127.0.0.1');
    }

    public function test_the_footer_links_open_the_popups_before_launch(): void
    {
        $page = $this->get('/')->assertOk();

        $page->assertSee('href="'.route('contact').'" class="site-footer__legal-link" data-popup-open="contact">Contact', false);
        $page->assertSee('href="'.route('privacy').'" class="site-footer__legal-link" data-popup-open="privacy">Privacy', false);
        $page->assertSee('href="'.route('privacy').'#cookies-and-your-choices" class="site-footer__legal-link" data-popup-open="privacy" data-popup-anchor="cookies-and-your-choices">Cookie settings', false);
        $page->assertSee('data-popup="contact"', false);
        $page->assertSee('data-popup="privacy"', false);
        $page->assertDontSee('data-popup-initial', false);
    }

    public function test_the_footer_links_are_plain_links_once_live(): void
    {
        config(['oof.site_live' => true]);

        foreach (['/', '/contact', '/privacy'] as $path) {
            $page = $this->get($path)->assertOk();

            $page->assertSee('href="'.route('contact').'" class="site-footer__legal-link">Contact', false);
            $page->assertSee('href="'.route('privacy').'" class="site-footer__legal-link">Privacy', false);
            $page->assertDontSee('data-popup', false);
        }
    }

    public function test_the_cookie_banner_links_to_the_privacy_popup_before_launch(): void
    {
        config(['oof.analytics.measurement_id' => self::ANALYTICS_ID]);

        $this->get('/')->assertSee('<a href="'.route('privacy').'" class="cookie-consent__link" data-popup-open="privacy">Privacy statement</a>', false);
    }

    public function test_the_cookie_banner_links_to_the_privacy_page_once_live(): void
    {
        config(['oof.analytics.measurement_id' => self::ANALYTICS_ID, 'oof.site_live' => true]);

        $this->get('/')->assertSee('<a href="'.route('privacy').'" class="cookie-consent__link">Privacy statement</a>', false);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function popupAddresses(): array
    {
        return [
            'contact' => ['contact', 'Contact · OOF!', 'Drop us a note.'],
            'privacy' => ['privacy', 'Privacy · OOF!', 'What we keep, and why.'],
        ];
    }

    #[DataProvider('popupAddresses')]
    public function test_a_direct_address_shows_the_holding_page_with_that_popup_open(string $popup, string $title, string $heading): void
    {
        $response = $this->get(route($popup))->assertOk();

        $response->assertSee("<title>{$title}</title>", false);
        $response->assertSee("Something's being glued together.", false);
        $response->assertSee('data-popup-initial="'.$popup.'" open', false);
        $response->assertSee($heading);
        $response->assertDontSee('data-site-header', false);

        $panes = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR)->querySelectorAll('[data-popup]');

        foreach ($panes as $pane) {
            $this->assertSame($pane->getAttribute('data-popup') !== $popup, $pane->hasAttribute('hidden'));
        }
    }

    #[DataProvider('popupAddresses')]
    public function test_a_direct_address_is_a_page_of_its_own_once_live(string $popup, string $title, string $heading): void
    {
        config(['oof.site_live' => true]);

        $response = $this->get(route($popup))->assertOk();

        $response->assertSee("<title>{$title}</title>", false);
        $response->assertSee($heading);
        $response->assertSee('data-site-header', false);
        $response->assertDontSee('data-popup', false);
        $response->assertDontSee("Something's being glued together.", false);
    }

    public function test_the_popup_is_sent_validated_and_thanked_without_leaving_the_holding_page(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $invalid = $this->sendFromPopup(['email' => 'nope', 'message' => '']);

        $this->assertIsFragment($invalid);
        $invalid->assertSee('That doesn&#039;t look like an email address.', false);
        $invalid->assertSee('Please write a message.');
        $invalid->assertSee('value="nope"', false);
        Mail::assertNothingSent();

        $sent = $this->sendFromPopup();

        $this->assertIsFragment($sent);
        $sent->assertSee("Thanks, it's in the post.", false);
        $sent->assertSee('class="contact-link contact-sent__link" data-popup-close>', false);
        Mail::assertSent(ContactMessage::class, 1);
    }

    public function test_without_javascript_the_form_comes_back_in_the_open_popup(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $response = $this->from('/')->post(route('contact.store'), $this->input(['message' => '']));

        $response->assertRedirect(route('contact'));
        $this->followRedirects($response)
            ->assertSee('data-popup-initial="contact" open', false)
            ->assertSee('Please write a message.');
    }

    public function test_the_form_on_the_contact_page_still_works_once_live(): void
    {
        config(['oof.site_live' => true]);
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $response = $this->post(route('contact.store'), $this->input());

        $response->assertRedirect(route('contact'));
        $this->followRedirects($response)
            ->assertSee("Thanks, it's in the post.", false)
            ->assertSee('data-site-header', false);
        Mail::assertSent(ContactMessage::class, 1);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function holdingPageStates(): array
    {
        return [
            'holding page' => ['/', ''],
            'contact popup' => ['/contact', ''],
            'privacy popup' => ['/privacy', ''],
            'with the cookie banner' => ['/', self::ANALYTICS_ID],
        ];
    }

    #[DataProvider('holdingPageStates')]
    public function test_nothing_on_the_holding_page_leads_to_a_locked_page(string $path, string $analyticsId): void
    {
        config(['oof.analytics.measurement_id' => $analyticsId]);

        $this->assertLeadsNowhereLocked($this->get($path)->assertOk());
    }

    public function test_the_forms_answers_lead_to_no_locked_page(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $this->assertLeadsNowhereLocked($this->sendFromPopup(['message' => '']));
        $this->assertLeadsNowhereLocked($this->sendFromPopup());
    }

    /**
     * Follows every internal link and form on the page: each must answer
     * itself, not turn the visitor away as the site.live pages do.
     */
    private function assertLeadsNowhereLocked(TestResponse $response): void
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html>'.$response->getContent(), LIBXML_NOERROR);
        $addresses = [];

        foreach ($document->querySelectorAll('a[href], area[href], form[action]') as $element) {
            $address = $element->getAttribute('href') ?? $element->getAttribute('action');

            if (str_starts_with($address, url('/')) || (str_starts_with($address, '/') && ! str_starts_with($address, '//'))) {
                $addresses[] = strtok($address, '#');
            }
        }

        foreach (array_unique($addresses) as $address) {
            $this->assertSame(200, $this->get($address)->getStatusCode(), "{$address} is locked before launch.");
        }
    }

    private function assertIsFragment(TestResponse $response): void
    {
        $response->assertOk();
        $response->assertDontSee('<html', false);
        $response->assertDontSee('site-footer', false);
    }

    /**
     * As contact-popup.js does: post, then follow the redirect with the same header.
     *
     * @param  array<string, string>  $overrides
     */
    private function sendFromPopup(array $overrides = []): TestResponse
    {
        $this->withHeader('X-Popup', '1');

        $response = $this->post(route('contact.store'), $this->input($overrides));
        $response->assertRedirect(route('contact'));
        $page = $this->get(route('contact'));

        $this->flushHeaders();

        return $page;
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return array_merge([
            'email' => 'fan@example.com',
            'topic' => 'other',
            'message' => 'Hello.',
            'name' => '',
            'cf-turnstile-response' => 'test-token',
        ], $overrides);
    }
}
