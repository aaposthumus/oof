<?php

namespace Tests\Feature\PreRace;

use App\Support\PreRace\MetNoClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class MetNoClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['metno.contact_email' => 'press@example.com']);
        Http::preventStrayRequests();
    }

    private function client(): MetNoClient
    {
        return app(MetNoClient::class);
    }

    public function test_asks_with_the_app_and_contact_in_the_user_agent_and_four_decimals(): void
    {
        Http::fake(['api.met.no/*' => Http::response(['properties' => ['timeseries' => []]])]);

        $this->client()->forecast(25.490012345, 51.45429);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.met.no/weatherapi/locationforecast/2.0/complete?lat=25.49&lon=51.4543'
            && $request->header('User-Agent') === ['OOFONE/1.0 theoofone.com press@example.com']);
    }

    public function test_uses_the_stored_forecast_until_it_expires_then_asks_if_it_changed(): void
    {
        $this->travelTo('2026-11-29 19:00:00');
        Http::fakeSequence('api.met.no/*')
            ->push(['version' => 1], 200, ['Expires' => 'Sun, 29 Nov 2026 19:15:00 GMT', 'Last-Modified' => 'Sun, 29 Nov 2026 18:45:00 GMT'])
            ->push('', 304, ['Expires' => 'Sun, 29 Nov 2026 19:45:00 GMT'])
            ->push(['version' => 2], 200, ['Expires' => 'Sun, 29 Nov 2026 20:30:00 GMT', 'Last-Modified' => 'Sun, 29 Nov 2026 19:50:00 GMT']);

        $this->assertSame(['version' => 1], $this->client()->forecast(25.49, 51.4542));

        $this->travelTo('2026-11-29 19:10:00');
        $this->assertSame(['version' => 1], $this->client()->forecast(25.49, 51.4542));
        Http::assertSentCount(1);

        $this->travelTo('2026-11-29 19:20:00');
        $this->assertSame(['version' => 1], $this->client()->forecast(25.49, 51.4542));
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->header('If-Modified-Since') === ['Sun, 29 Nov 2026 18:45:00 GMT']);

        $this->travelTo('2026-11-29 19:30:00');
        $this->client()->forecast(25.49, 51.4542);
        Http::assertSentCount(2);

        $this->travelTo('2026-11-29 19:50:00');
        $this->assertSame(['version' => 2], $this->client()->forecast(25.49, 51.4542));
        Http::assertSentCount(3);
    }

    public function test_requests_nothing_without_a_contact_email(): void
    {
        config(['metno.contact_email' => '']);
        Http::fake();

        try {
            $this->client()->forecast(25.49, 51.4542);
            $this->fail('No contact email should stop the request.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('METNO_CONTACT_EMAIL', $exception->getMessage());
        }

        Http::assertNothingSent();
    }
}
