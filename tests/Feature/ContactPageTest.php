<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Support\Turnstile;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'oof.site_live' => true,
            'oof.contact_to' => 'hello@theoofone.test',
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
        ]);

        RateLimiter::clear('contact-form:127.0.0.1');
    }

    public function test_the_contact_page_renders_the_form(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('<title>Contact · OOF!</title>', false);
        $response->assertSee('data-site-header', false);
        $response->assertSee('<footer class="site-footer">', false);
        $response->assertDontSee('aria-current="page"', false);
        $response->assertSee('Drop us a note.');
        $response->assertSeeInOrder(['class="contact-card contact-form"', 'class="tape tape--medium"'], false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-tape'));
        $response->assertSee('Did we get a number wrong? Got an idea we need to hear? Or did someone just go OOF and you have to tell somebody? Write to us. We read every note and reply by email.', false);
        $response->assertSee('placeholder="Which round, what happened, what looks off?"', false);
        $response->assertSee('action="'.route('contact.store').'"', false);
        $response->assertSeeInOrder([
            '<option value="data-correction" selected>Data correction</option>',
            '<option value="rights-or-concerns" >Rights or concerns</option>',
            '<option value="other" >Other</option>',
        ], false);
        $response->assertSee('<div class="contact-turnstile" data-contact-turnstile data-sitekey="1x00000000000000000000AA">', false);
        $response->assertSeeInOrder(['class="contact-turnstile__badge"', 'Protected by Cloudflare Turnstile', 'data-contact-turnstile-widget'], false);
        $response->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=oofTurnstileReady', false);
        $response->assertSee('<a href="'.route('privacy').'" class="contact-link">privacy statement</a>', false);
        $response->assertDontSee("Thanks, it's in the post.", false);
    }

    public function test_missing_and_invalid_fields_show_errors_and_keep_old_input(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $response = $this->from(route('contact'))->post(route('contact.store'), [
            'email' => 'not-an-email',
            'topic' => 'other',
            'message' => '',
            'name' => str_repeat('a', 101),
            'cf-turnstile-response' => 'token',
        ]);

        $response->assertRedirect(route('contact'));

        $page = $this->followRedirects($response);

        $page->assertSee('<span id="contact-email-error" class="contact-field__error">That doesn&#039;t look like an email address.</span>', false);
        $page->assertSee('Please write a message.');
        $page->assertSee('Please keep your name under 100 characters.');
        $page->assertSee('value="not-an-email"', false);
        $page->assertSee('<option value="other" selected>Other</option>', false);
        Mail::assertNothingSent();
    }

    public function test_a_message_over_5000_characters_and_an_unknown_topic_are_refused(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $response = $this->from(route('contact'))->post(route('contact.store'), $this->validInput([
            'topic' => 'gossip',
            'message' => str_repeat('a', 5001),
        ]));

        $response->assertSessionHasErrors([
            'topic' => 'Please choose one of the topics.',
            'message' => 'Please keep your message under 5,000 characters.',
        ]);
        Mail::assertNothingSent();
    }

    public function test_a_failed_turnstile_check_sends_nothing(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);
        Mail::fake();

        $response = $this->from(route('contact'))->post(route('contact.store'), $this->validInput());

        $response->assertRedirect(route('contact'));
        $response->assertSessionHasErrors(['cf-turnstile-response' => "We couldn't check that you're a person. Please try again."]);
        $response->assertSessionHasInput('message', 'Lap 12 looks off.');
        Mail::assertNothingSent();
        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === Turnstile::SITEVERIFY_URL
            && $request['secret'] === '1x0000000000000000000000000000000AA'
            && $request['response'] === 'test-token');
    }

    public function test_a_missing_turnstile_token_is_refused_without_asking_cloudflare(): void
    {
        Http::fake();
        Mail::fake();

        $response = $this->from(route('contact'))->post(route('contact.store'), $this->validInput(['cf-turnstile-response' => '']));

        $response->assertSessionHasErrors('cf-turnstile-response');
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_a_message_is_emailed_and_the_page_shows_the_after_sending_state(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $response = $this->post(route('contact.store'), $this->validInput(['name' => 'Jane Doe']));

        $response->assertRedirect(route('contact'));
        $response->assertSessionHasNoErrors();

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            $mail->assertTo('hello@theoofone.test');
            $mail->assertHasReplyTo('fan@example.com', 'Jane Doe');
            $mail->assertHasSubject('OOF contact: Data correction');
            $mail->assertSeeInText('Topic: Data correction');
            $mail->assertSeeInText('Name: Jane Doe');
            $mail->assertSeeInText('Email: fan@example.com');
            $mail->assertSeeInText('Lap 12 looks off.');

            return true;
        });

        $page = $this->followRedirects($response);

        $page->assertSee("Thanks, it's in the post.", false);
        $page->assertSee('Your message has been sent. We\'ll reply to the email address you gave us.', false);
        $page->assertSee('<a href="'.route('home').'" class="contact-link contact-sent__link">Back to the home page →</a>', false);
        $page->assertDontSee('data-contact-turnstile', false);

        $this->get(route('contact'))->assertDontSee("Thanks, it's in the post.", false);
    }

    public function test_without_a_name_the_reply_to_is_only_the_email_address(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        $this->post(route('contact.store'), $this->validInput(['topic' => 'rights-or-concerns']));

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            $mail->assertHasReplyTo('fan@example.com');
            $mail->assertHasSubject('OOF contact: Rights or concerns');
            $mail->assertSeeInText('Name: (not given)');

            return $mail->envelope()->replyTo[0]->name === null;
        });
    }

    public function test_the_sixth_message_in_an_hour_gets_a_friendly_error(): void
    {
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();

        for ($sent = 0; $sent < 5; $sent++) {
            $this->post(route('contact.store'), $this->validInput())->assertSessionHasNoErrors();
        }

        $response = $this->from(route('contact'))->post(route('contact.store'), $this->validInput());

        $response->assertRedirect(route('contact'));
        Mail::assertSentCount(5);

        $page = $this->followRedirects($response);

        $page->assertSee('<p class="contact-form__error" role="alert">That&#039;s a lot of notes in one hour. Please try again in 60 minutes.</p>', false);
        $page->assertSee('Lap 12 looks off.</textarea>', false);

        $this->travel(61)->minutes();

        $this->post(route('contact.store'), $this->validInput())->assertSessionHasNoErrors();
        Mail::assertSentCount(6);
    }

    public function test_with_no_recipient_a_warning_is_logged_and_the_after_sending_state_is_shown(): void
    {
        config(['oof.contact_to' => '']);
        Http::fake([Turnstile::SITEVERIFY_URL => Http::response(['success' => true])]);
        Mail::fake();
        Log::spy();

        $response = $this->post(route('contact.store'), $this->validInput());

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('contact_sent', true);
        Mail::assertNothingSent();
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Contact form message not sent: OOF_CONTACT_TO is empty.', ['topic' => 'data-correction']);

        $this->followRedirects($response)->assertSee("Thanks, it's in the post.", false);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'email' => 'fan@example.com',
            'topic' => 'data-correction',
            'message' => 'Lap 12 looks off.',
            'name' => '',
            'cf-turnstile-response' => 'test-token',
        ], $overrides);
    }
}
