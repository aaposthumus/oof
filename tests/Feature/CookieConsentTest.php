<?php

namespace Tests\Feature;

use App\Support\CookieConsent;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CookieConsentTest extends TestCase
{
    private const string ID = 'G-TEST12345';

    public function test_without_a_measurement_id_nothing_analytics_related_is_on_the_page(): void
    {
        config(['oof.analytics.measurement_id' => '']);

        $response = $this->get('/')->assertOk();

        $response->assertDontSee('data-cookie-consent', false);
        $response->assertDontSee('data-cookie-settings', false);
        $response->assertDontSee('A few cookies, no crumbs');
        $response->assertDontSee('googletagmanager', false);
        $response->assertSee('href="'.url('/privacy').'#cookies-and-your-choices" class="site-footer__legal-link" data-popup-open="privacy" data-popup-anchor="cookies-and-your-choices">Cookie settings', false);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformedIds(): array
    {
        return [
            'universal analytics' => ['UA-12345-1'],
            'markup' => ['G-ABC"><script>'],
            'lowercase' => ['g-abc12345'],
        ];
    }

    #[DataProvider('malformedIds')]
    public function test_a_malformed_measurement_id_counts_as_none(string $id): void
    {
        config(['oof.analytics.measurement_id' => $id]);

        $this->assertNull(CookieConsent::measurementId());
        $this->get('/')->assertOk()->assertDontSee('data-cookie-consent', false);
    }

    public function test_on_a_first_visit_the_banner_asks_on_every_kind_of_page_including_the_holding_page(): void
    {
        config(['oof.analytics.measurement_id' => self::ID, 'oof.pages_visible' => true]);

        foreach (['/', '/about', '/privacy', '/contact'] as $path) {
            $response = $this->get($path)->assertOk();

            $this->assertSame(1, substr_count($response->getContent(), 'class="cookie-consent"'), $path);
            $response->assertSee('data-measurement-id="'.self::ID.'"', false);
            $response->assertSee('data-consent-required', false);
            $response->assertSee('data-consent-choice=""', false);
        }
    }

    public function test_the_banner_offers_both_categories_and_the_three_choices(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        $response = $this->get('/')->assertOk();

        $response->assertSee('aria-labelledby="cookie-consent-title"', false);
        $response->assertSee('A few cookies, no crumbs');
        $response->assertSeeInOrder(['Necessary', 'Always on', 'Analytics', 'Which pages get read, via Google Analytics']);
        $response->assertSee('<input type="checkbox" role="switch" class="cookie-consent__switch" checked disabled', false);
        $response->assertSee('data-consent-analytics', false);
        $response->assertSeeInOrder(['Accept all', 'Necessary only', 'Save my choice', 'Settings']);
        $response->assertSee('data-consent-cookie="oof_consent"', false);
        $response->assertSee('data-consent-days="365"', false);
    }

    public function test_the_google_tag_is_never_in_the_page_itself_only_requested_by_the_script_after_consent(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        foreach ([null, '1.analytics', '1.necessary'] as $choice) {
            $response = $choice === null ? $this->get('/') : $this->withUnencryptedCookie(CookieConsent::COOKIE, $choice)->get('/');

            $response->assertDontSee('googletagmanager', false);
            $response->assertDontSee('google-analytics', false);
        }
    }

    public function test_an_accepted_choice_is_remembered_and_the_banner_stays_closed(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        $response = $this->withUnencryptedCookie(CookieConsent::COOKIE, '1.analytics')->get('/');

        $this->assertBannerClosedWith($response, 'analytics');
    }

    public function test_a_necessary_only_choice_is_remembered_and_the_banner_stays_closed(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        $response = $this->withUnencryptedCookie(CookieConsent::COOKIE, '1.necessary')->get('/');

        $this->assertBannerClosedWith($response, 'necessary');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unusableChoices(): array
    {
        return [
            'an older version' => ['0.analytics'],
            'an unknown category' => ['1.marketing'],
            'no version' => ['analytics'],
            'garbage' => ['{"analytics":true}'],
        ];
    }

    #[DataProvider('unusableChoices')]
    public function test_an_unusable_choice_counts_as_none_and_the_banner_asks_again(string $value): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        $this->withUnencryptedCookie(CookieConsent::COOKIE, $value)->get('/')
            ->assertSee('data-consent-required', false)
            ->assertSee('data-consent-choice=""', false);
    }

    public function test_the_choice_cookie_is_read_without_encryption_so_the_script_can_write_it(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);
        $request = Request::create('/', cookies: [CookieConsent::COOKIE => '1.analytics']);

        $this->assertSame('analytics', CookieConsent::choice($request));
        $this->assertFalse(CookieConsent::needsChoice($request));
        $this->assertTrue(CookieConsent::needsChoice(Request::create('/')));
        $this->assertFalse(app(EncryptCookies::class)->isDisabled(config('session.cookie')));
        $this->assertTrue(app(EncryptCookies::class)->isDisabled(CookieConsent::COOKIE));
    }

    public function test_the_footer_and_the_privacy_page_reopen_the_banner(): void
    {
        config(['oof.analytics.measurement_id' => self::ID]);

        $this->get('/privacy')
            ->assertSee('href="'.url('/privacy').'#cookies-and-your-choices" class="site-footer__legal-link" data-cookie-settings>Cookie settings', false)
            ->assertSee('<a href="#cookies-and-your-choices" class="privacy-button" data-cookie-settings>Open cookie settings</a>', false);
    }

    private function assertBannerClosedWith(TestResponse $response, string $choice): void
    {
        $response->assertOk();
        $response->assertSee('data-cookie-consent', false);
        $response->assertSee('data-consent-choice="'.$choice.'"', false);
        $response->assertDontSee('data-consent-required', false);
    }
}
