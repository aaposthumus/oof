<?php

namespace Tests\Feature\PreRace;

use App\Models\Circuit;
use App\Support\PreRace\RaceStartForecast;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RaceStartForecastTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function document(): array
    {
        $hourly = fn (string $time, float $temperature) => ['time' => $time, 'data' => ['instant' => ['details' => ['air_temperature' => $temperature]], 'next_1_hours' => ['summary' => ['symbol_code' => 'rain'], 'details' => ['precipitation_amount' => 1.2]]]];
        $sixHourly = fn (string $time, float $temperature) => ['time' => $time, 'data' => ['instant' => ['details' => ['air_temperature' => $temperature]], 'next_6_hours' => ['summary' => ['symbol_code' => 'cloudy'], 'details' => ['precipitation_amount' => 3.4]]]];

        return ['properties' => ['meta' => ['updated_at' => '2026-12-01T06:00:00Z'], 'timeseries' => [
            $hourly('2026-12-01T13:00:00Z', 22.0),
            $hourly('2026-12-01T14:00:00Z', 23.0),
            $sixHourly('2026-12-06T12:00:00Z', 26.0),
            $sixHourly('2026-12-06T18:00:00Z', 24.0),
        ]]];
    }

    private function forecast(): RaceStartForecast
    {
        return app(RaceStartForecast::class);
    }

    public function test_takes_the_hourly_step_of_the_start_hour(): void
    {
        $forecast = $this->forecast()->atStart($this->document(), CarbonImmutable::parse('2026-12-01 13:30:00'));

        $this->assertSame(['2026-12-01T13:00:00Z', 1, 22.0, 1.2, 'rain'], [$forecast['time'], $forecast['period_hours'], $forecast['air_temperature'], $forecast['precipitation_amount'], $forecast['symbol_code']]);
    }

    public function test_further_ahead_takes_the_six_hour_period_that_holds_the_start(): void
    {
        $forecast = $this->forecast()->atStart($this->document(), CarbonImmutable::parse('2026-12-06 13:00:00'));

        $this->assertSame(['2026-12-06T12:00:00Z', 6, 26.0, 3.4], [$forecast['time'], $forecast['period_hours'], $forecast['air_temperature'], $forecast['precipitation_amount']]);
    }

    public function test_a_start_outside_the_steps_has_no_forecast(): void
    {
        $this->assertNull($this->forecast()->atStart($this->document(), CarbonImmutable::parse('2026-12-01 10:00:00')));
        $this->assertNull($this->forecast()->atStart($this->document(), CarbonImmutable::parse('2026-12-01 16:00:00')));
    }

    public function test_requests_nothing_for_a_race_beyond_the_horizon_or_a_circuit_without_coordinates(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $this->travelTo('2026-11-20 12:00:00');
        $circuit = Circuit::factory()->create(['latitude' => 24.4672, 'longitude' => 54.6031]);

        $this->assertNull($this->forecast()->for($circuit, CarbonImmutable::parse('2026-12-06 13:00:00')));
        $this->assertNull($this->forecast()->for(Circuit::factory()->create(), CarbonImmutable::parse('2026-11-22 13:00:00')));

        Http::assertNothingSent();
    }
}
