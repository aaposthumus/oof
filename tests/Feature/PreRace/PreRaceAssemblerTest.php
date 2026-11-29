<?php

namespace Tests\Feature\PreRace;

use App\Enums\SessionType;
use App\Models\Driver;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Models\StartingGridSlot;
use App\Models\Stint;
use App\Models\TyreNomination;
use App\Models\TyreNominationSuggestion;
use App\Models\WeatherSample;
use App\Support\PreRace\PreRaceAssembler;
use App\Support\PreRace\PreRaceData;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

class PreRaceAssemblerTest extends TestCase
{
    use BuildsSessions;
    use LazilyRefreshDatabase;

    private Round $weekend;

    private RaceSession $qualifying;

    protected function setUp(): void
    {
        parent::setUp();

        $this->weekend = $this->round(2026, 18, ['name' => 'United States Grand Prix', 'date' => '2026-10-25', 'time' => '19:00:00']);
        $this->qualifying = RaceSession::factory()->for($this->weekend)->create(['type' => SessionType::Qualifying, 'openf1_session_key' => 11392]);
        RaceSession::factory()->for($this->weekend)->create(['type' => SessionType::Race]);
    }

    /**
     * Qualifying entries, each "car number => qualifying position".
     *
     * @param  array<int, int>  $positions
     */
    private function qualified(array $positions): void
    {
        $team = SeasonTeam::factory()->create(['season_id' => $this->weekend->season_id, 'name' => 'Aston Martin']);

        foreach ($positions as $carNumber => $position) {
            $driver = Driver::factory()->create(['code' => 'D'.str_pad((string) $carNumber, 2, '0', STR_PAD_LEFT)]);
            $this->qualifying($this->car($this->qualifying, $carNumber, $team, $driver), $position);
        }
    }

    /**
     * OpenF1's starting grid of the qualifying session, "car number => grid slot".
     *
     * @param  array<int, int>  $slots
     */
    private function startingGrid(array $slots): void
    {
        $this->travelTo('2026-10-25 08:00:00');

        foreach ($slots as $carNumber => $slot) {
            StartingGridSlot::factory()->for($this->qualifying)->create([
                'driver_number' => $carNumber,
                'driver_entry_id' => $this->qualifying->driverEntries()->where('car_number', $carNumber)->value('id'),
                'position' => $slot,
                'lap_duration_millis' => 94_000 + $slot * 100,
            ]);
        }

        $this->travelBack();
    }

    /**
     * MET Norway's forecast document with hourly steps from 18:00 to 21:00 on race day.
     *
     * @return array<string, mixed>
     */
    private function metNoDocument(): array
    {
        $step = fn (string $time, float $temperature, ?float $probability = null) => [
            'time' => $time,
            'data' => [
                'instant' => ['details' => ['air_temperature' => $temperature, 'relative_humidity' => 40.5, 'wind_speed' => 3.2, 'wind_from_direction' => 150.0, 'cloud_area_fraction' => 12.5]],
                'next_1_hours' => ['summary' => ['symbol_code' => 'clearsky_day'], 'details' => array_filter(['precipitation_amount' => 0.0, 'probability_of_precipitation' => $probability], fn ($value) => $value !== null)],
            ],
        ];

        return ['type' => 'Feature', 'properties' => ['meta' => ['updated_at' => '2026-10-25T06:30:00Z'], 'timeseries' => [
            $step('2026-10-25T18:00:00Z', 27.0),
            $step('2026-10-25T19:00:00Z', 28.4, 10.0),
            $step('2026-10-25T20:00:00Z', 27.9),
        ]]];
    }

    private function assemble(): PreRaceData
    {
        return app(PreRaceAssembler::class)->assemble($this->weekend->fresh());
    }

    public function test_the_grid_is_openf1s_starting_grid_with_the_places_each_car_moved_from_qualifying(): void
    {
        $this->qualified([12 => 1, 5 => 2, 44 => 3]);
        $this->startingGrid([12 => 1, 44 => 2, 5 => 3]);

        $data = $this->assemble();

        $this->assertSame(PreRaceData::GridFromOpenF1, $data->gridSource);
        $this->assertSame('2026-10-25T08:00:00Z', $data->gridUpdatedAt);
        $this->assertSame([[1, 'D12', 1, 0], [2, 'D44', 3, -1], [3, 'D05', 2, 1]], array_map(
            fn (array $slot) => [$slot['position'], $slot['driver']['code'], $slot['qualifying_position'], $slot['places_moved']],
            $data->grid,
        ));
        $this->assertSame('Aston Martin', $data->grid[0]['driver']['team']);
        $this->assertSame(94.1, $data->grid[0]['lap_duration']);
    }

    public function test_a_car_that_qualified_but_has_no_grid_slot_is_listed_apart(): void
    {
        $this->qualified([12 => 1, 18 => 2, 44 => 3]);
        $this->startingGrid([12 => 1, 44 => 2]);

        $data = $this->assemble();

        $this->assertSame([18], array_column($data->notOnGrid, 'car_number'));
        $this->assertContains('Some cars that qualified have no grid slot.', $data->notes);
    }

    public function test_without_openf1s_grid_the_qualifying_order_is_used_and_flagged(): void
    {
        $this->qualified([5 => 2, 12 => 1]);

        $data = $this->assemble();

        $this->assertSame(PreRaceData::GridFromQualifying, $data->gridSource);
        $this->assertNull($data->gridUpdatedAt);
        $this->assertSame([12, 5], array_column(array_column($data->grid, 'driver'), 'car_number'));
        $this->assertSame([null, null], array_column($data->grid, 'places_moved'));
        $this->assertContains('OpenF1 has no starting grid stored for this round: the grid is the qualifying order, without penalties.', $data->notes);
    }

    public function test_without_qualifying_there_is_no_grid(): void
    {
        $data = $this->assemble();

        $this->assertSame(PreRaceData::GridUnknown, $data->gridSource);
        $this->assertSame([], $data->grid);
    }

    public function test_weather_is_summarised_per_session_before_the_race_with_the_last_reading(): void
    {
        $practice = RaceSession::factory()->for($this->weekend)->create(['type' => SessionType::Practice1]);
        $race = $this->weekend->raceSessions()->where('type', SessionType::Race)->first();
        WeatherSample::factory()->for($practice)->create(['recorded_at' => '2026-10-23 17:00:00', 'air_temperature' => 24.0, 'track_temperature' => 38.0, 'humidity' => 40.0, 'wind_speed' => 2.0, 'rainfall' => false]);
        WeatherSample::factory()->for($practice)->create(['recorded_at' => '2026-10-23 17:01:00', 'air_temperature' => 25.5, 'track_temperature' => 40.2, 'humidity' => 50.0, 'wind_speed' => 3.1, 'rainfall' => true]);
        WeatherSample::factory()->for($this->qualifying)->create(['recorded_at' => '2026-10-24 21:00:00', 'air_temperature' => 22.0, 'track_temperature' => 30.0, 'humidity' => 60.0, 'wind_speed' => 1.0, 'rainfall' => false]);
        WeatherSample::factory()->for($race)->create(['recorded_at' => '2026-10-25 19:00:00', 'air_temperature' => 99.0]);

        $data = $this->assemble();

        $this->assertSame(['FP1', 'Qualifying'], array_column($data->weather, 'session'));
        $this->assertSame(['min' => 24.0, 'max' => 25.5], $data->weather[0]['air_temperature']);
        $this->assertSame(['min' => 38.0, 'max' => 40.2], $data->weather[0]['track_temperature']);
        $this->assertSame(45.0, $data->weather[0]['humidity_average']);
        $this->assertSame(3.1, $data->weather[0]['wind_speed_max']);
        $this->assertTrue($data->weather[0]['rainfall']);
        $this->assertFalse($data->weather[1]['rainfall']);
        $this->assertSame('Qualifying', $data->latestReading['session']);
        $this->assertSame(22.0, $data->latestReading['air_temperature']);
    }

    public function test_a_track_temperature_of_zero_is_a_sensor_dropout_and_left_out(): void
    {
        WeatherSample::factory()->for($this->qualifying)->create(['recorded_at' => '2026-10-24 21:00:00', 'track_temperature' => 36.5]);
        WeatherSample::factory()->for($this->qualifying)->create(['recorded_at' => '2026-10-24 21:01:00', 'track_temperature' => 0.0]);

        $data = $this->assemble();

        $this->assertSame(['min' => 36.5, 'max' => 36.5], $data->weather[0]['track_temperature']);
        $this->assertNull($data->latestReading['track_temperature']);
    }

    public function test_no_weather_readings_are_noted(): void
    {
        $data = $this->assemble();

        $this->assertSame([], $data->weather);
        $this->assertNull($data->latestReading);
        $this->assertContains('No weather readings are stored for this weekend yet.', $data->notes);
    }

    public function test_tyres_count_the_stints_laps_and_cars_per_compound_in_each_session_before_the_race(): void
    {
        $practice = RaceSession::factory()->for($this->weekend)->create(['type' => SessionType::Practice1]);
        $race = $this->weekend->raceSessions()->where('type', SessionType::Race)->first();
        Stint::factory()->for($practice)->create(['driver_number' => 12, 'stint_number' => 1, 'compound' => 'HARD', 'lap_start' => 1, 'lap_end' => 10]);
        Stint::factory()->for($practice)->create(['driver_number' => 12, 'stint_number' => 2, 'compound' => 'SOFT', 'lap_start' => 11, 'lap_end' => 14]);
        Stint::factory()->for($practice)->create(['driver_number' => 44, 'stint_number' => 1, 'compound' => 'SOFT', 'lap_start' => 1, 'lap_end' => 5]);
        Stint::factory()->for($practice)->create(['driver_number' => 44, 'stint_number' => 2, 'compound' => null]);
        Stint::factory()->for($this->qualifying)->create(['driver_number' => 12, 'stint_number' => 1, 'compound' => 'SOFT', 'lap_start' => 1, 'lap_end' => null]);
        Stint::factory()->for($race)->create(['driver_number' => 12, 'stint_number' => 1, 'compound' => 'MEDIUM']);

        $data = $this->assemble();

        $this->assertSame([
            ['session' => 'FP1', 'compounds' => [
                ['compound' => 'SOFT', 'stints' => 2, 'laps' => 9, 'drivers' => 2],
                ['compound' => 'HARD', 'stints' => 1, 'laps' => 10, 'drivers' => 1],
            ]],
            ['session' => 'Qualifying', 'compounds' => [
                ['compound' => 'SOFT', 'stints' => 1, 'laps' => 0, 'drivers' => 1],
            ]],
        ], $data->tyres);
        $this->assertSame(['SOFT', 'HARD'], $data->dryCompoundsSeen);
    }

    public function test_the_race_start_and_the_array_form(): void
    {
        $array = $this->assemble()->toArray();

        $this->assertSame(['year' => 2026, 'round' => 18, 'name' => 'United States Grand Prix', 'circuit' => $this->weekend->circuit?->name, 'starts_at' => '2026-10-25T19:00:00Z'], $array['race']);
        $this->assertSame(['race', 'grid', 'weather', 'tyres', 'notes'], array_keys($array));
        $this->assertSame(['source', 'updated_at', 'slots', 'not_on_grid'], array_keys($array['grid']));
        $this->assertSame(['sessions', 'latest_reading', 'forecast'], array_keys($array['weather']));
        $this->assertSame(['nomination', 'sessions', 'dry_compounds_seen'], array_keys($array['tyres']));
    }

    public function test_the_forecast_is_met_norways_for_the_hour_of_the_race_start(): void
    {
        config(['metno.contact_email' => 'press@example.com']);
        $this->weekend->circuit->update(['latitude' => 30.1328, 'longitude' => -97.6411]);
        Http::preventStrayRequests();
        Http::fake(['api.met.no/*' => Http::response($this->metNoDocument(), 200, ['Expires' => 'Sun, 25 Oct 2026 10:30:00 GMT', 'Last-Modified' => 'Sun, 25 Oct 2026 06:30:00 GMT'])]);
        $this->travelTo('2026-10-25 09:00:00');

        $forecast = $this->assemble()->forecast;

        $this->assertSame('2026-10-25T19:00:00Z', $forecast['time']);
        $this->assertSame(1, $forecast['period_hours']);
        $this->assertSame(28.4, $forecast['air_temperature']);
        $this->assertSame(10.0, $forecast['precipitation_probability']);
        $this->assertSame('clearsky_day', $forecast['symbol_code']);
        $this->assertSame('Weather forecast: MET Norway', $forecast['attribution']);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.met.no/weatherapi/locationforecast/2.0/complete?lat=30.1328&lon=-97.6411'
            && $request->header('User-Agent')[0] === 'OOFONE/1.0 theoofone.com press@example.com');
    }

    public function test_no_forecast_is_requested_for_a_race_that_started(): void
    {
        config(['metno.contact_email' => 'press@example.com']);
        $this->weekend->circuit->update(['latitude' => 30.1328, 'longitude' => -97.6411]);
        Http::preventStrayRequests();
        $this->travelTo('2026-10-26 09:00:00');

        $data = $this->assemble();

        $this->assertNull($data->forecast);
        $this->assertContains('No forecast: the race is not ahead within the forecast range.', $data->notes);
    }

    public function test_without_a_contact_email_no_forecast_is_requested(): void
    {
        config(['metno.contact_email' => null]);
        $this->weekend->circuit->update(['latitude' => 30.1328, 'longitude' => -97.6411]);
        Http::preventStrayRequests();
        $this->travelTo('2026-10-25 09:00:00');

        $data = $this->assemble();

        $this->assertNull($data->forecast);
        $this->assertContains('No forecast: MET Norway requires a contact in the User-Agent: set METNO_CONTACT_EMAIL.', $data->notes);
    }

    public function test_the_dry_compounds_carry_their_c_numbers_when_the_nomination_is_known(): void
    {
        TyreNomination::factory()->for($this->weekend)->create(['hard' => 1, 'medium' => 2, 'soft' => 3]);
        Stint::factory()->for($this->qualifying)->create(['driver_number' => 12, 'compound' => 'SOFT', 'lap_start' => 1, 'lap_end' => 3]);
        Stint::factory()->for($this->qualifying)->create(['driver_number' => 12, 'stint_number' => 2, 'compound' => 'INTERMEDIATE', 'lap_start' => 4, 'lap_end' => 5]);

        $data = $this->assemble();

        $this->assertSame(['hard' => 'C1', 'medium' => 'C2', 'soft' => 'C3'], array_slice($data->nomination, 0, 3));
        $this->assertSame([['compound' => 'SOFT', 'c_number' => 'C3', 'stints' => 1, 'laps' => 3, 'drivers' => 1], ['compound' => 'INTERMEDIATE', 'stints' => 1, 'laps' => 2, 'drivers' => 1]], $data->tyres[0]['compounds']);
        $this->assertNotContains('Pirelli\'s nomination for this round is not stored: compounds are SOFT, MEDIUM and HARD without C-numbers.', $data->notes);
    }

    public function test_a_suggestion_waiting_for_confirmation_is_not_a_nomination(): void
    {
        TyreNominationSuggestion::factory()->for($this->weekend)->create(['hard' => 1, 'medium' => 2, 'soft' => 3]);
        Stint::factory()->for($this->qualifying)->create(['driver_number' => 12, 'compound' => 'SOFT', 'lap_start' => 1, 'lap_end' => 3]);

        $data = $this->assemble();

        $this->assertNull($data->nomination);
        $this->assertArrayNotHasKey('c_number', $data->tyres[0]['compounds'][0]);
    }

    public function test_without_a_nomination_the_c_numbers_are_left_out(): void
    {
        Stint::factory()->for($this->qualifying)->create(['driver_number' => 12, 'compound' => 'SOFT', 'lap_start' => 1, 'lap_end' => 3]);

        $data = $this->assemble();

        $this->assertNull($data->nomination);
        $this->assertArrayNotHasKey('c_number', $data->tyres[0]['compounds'][0]);
        $this->assertContains('Pirelli\'s nomination for this round is not stored: compounds are SOFT, MEDIUM and HARD without C-numbers.', $data->notes);
    }
}
