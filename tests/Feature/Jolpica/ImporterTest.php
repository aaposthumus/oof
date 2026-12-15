<?php

namespace Tests\Feature\Jolpica;

use App\Jolpica\Importer;
use App\Models\DriverEntry;
use App\Models\LapTime;
use App\Models\RaceSession;
use App\Models\RawResponse;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImporterTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jolpica.min_request_interval_ms' => 0]);
    }

    /**
     * Fake the Jolpica API with minimal payloads for the given schedules.
     *
     * @param  array<int, array<int, string>>  $schedules  Race dates by season and round
     * @param  array<string, int>  $totals  Row totals by path, for pagination
     */
    private function fakeJolpica(array $schedules, array $totals = []): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.jolpi.ca/ergast/f1/*' => function (Request $request) use ($schedules, $totals) {
            $path = Str::after(parse_url($request->url(), PHP_URL_PATH), '/ergast/f1/');
            $meta = ['offset' => (string) ($request->data()['offset'] ?? 0), 'total' => (string) ($totals[$path] ?? 1)];

            if ($path === 'seasons.json') {
                $seasons = array_map(fn (int $year) => ['season' => (string) $year], array_keys($schedules));

                return Http::response(['MRData' => [...$meta, 'SeasonTable' => ['Seasons' => $seasons]]]);
            }

            if (preg_match('#^(\d{4})/races\.json$#', $path, $matches) === 1) {
                $races = [];

                foreach ($schedules[(int) $matches[1]] as $round => $date) {
                    $races[] = ['season' => $matches[1], 'round' => (string) $round, 'date' => $date];
                }

                return Http::response(['MRData' => [...$meta, 'RaceTable' => ['Races' => $races]]]);
            }

            return Http::response(['MRData' => [...$meta, 'RaceTable' => ['Races' => []]]]);
        }]);
    }

    private function requestsTo(string $path): int
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), "/ergast/f1/{$path}?"))->count();
    }

    /**
     * A race with one lap time stored, as the CSV dump leaves it.
     */
    private function raceWithLapTimes(int $year, int $round): void
    {
        $round = Round::factory()->for(Season::factory()->state(['year' => $year]))->create(['round_number' => $round]);
        $entry = DriverEntry::factory()->create(['race_session_id' => RaceSession::factory()->create(['round_id' => $round->id])->id]);

        LapTime::create(['driver_entry_id' => $entry->id, 'lap' => 1, 'position' => 1, 'time_millis' => 95_000]);
    }

    public function test_stores_every_page_of_every_endpoint_under_its_request_key(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2024 => [1 => '2024-03-02']], ['2024/results.json' => 150]);

        app(Importer::class)->import([2024]);

        $this->assertEqualsCanonicalizing([
            'jolpica:seasons:-:-:0',
            'jolpica:races:2024:-:0',
            'jolpica:results:2024:-:0',
            'jolpica:results:2024:-:100',
            'jolpica:qualifying:2024:-:0',
            'jolpica:driverstandings:2024:1:0',
            'jolpica:constructorstandings:2024:1:0',
            'jolpica:pitstops:2024:1:0',
        ], RawResponse::pluck('request_key')->all());
        $this->assertSame(150, RawResponse::firstWhere('request_key', 'jolpica:results:2024:-:100')->total_rows);
    }

    public function test_rerun_skips_responses_that_are_final(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2024 => [1 => '2024-03-02']]);

        app(Importer::class)->import([2024]);
        $report = app(Importer::class)->import([2024]);

        $this->assertSame(['fetched' => 0, 'skipped' => 7, 'planned' => 0], $report);
        Http::assertSentCount(7);
    }

    public function test_fetches_a_recent_round_again_until_it_is_final(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2026 => [1 => '2026-10-25', 2 => '2026-11-01']]);

        app(Importer::class)->import([2026]);
        $this->travelTo('2026-10-28 12:00:00'); // three days after the race: this fetch is final
        app(Importer::class)->import([2026]);
        $this->travelTo('2026-10-29 12:00:00');
        app(Importer::class)->import([2026]);

        $this->assertSame(2, $this->requestsTo('2026/1/driverstandings.json'));
    }

    public function test_season_list_is_fetched_daily_until_it_lists_next_season(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $this->fakeJolpica([2026 => [1 => '2026-03-08']]);

        app(Importer::class)->import();
        $this->travelTo('2026-12-10 18:00:00');
        app(Importer::class)->import();
        $this->assertSame(1, $this->requestsTo('seasons.json'));

        // Jolpica publishes the 2027 calendar; a fresh fake, so the requests below are counted afresh.
        $this->travelTo('2026-12-11 13:00:00');
        Http::swap(new Factory);
        $this->fakeJolpica([2026 => [1 => '2026-03-08'], 2027 => [1 => '2027-03-07', 2 => '2027-03-21']]);
        app(Importer::class)->import();

        $this->assertSame(1, $this->requestsTo('seasons.json'));
        $this->assertSame(1, $this->requestsTo('2027/races.json'));
        $this->assertCount(2, RawResponse::firstWhere('request_key', 'jolpica:races:2027:-:0')->payload['MRData']['RaceTable']['Races']);
    }

    public function test_season_list_that_lists_next_season_is_final_for_the_year(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $this->fakeJolpica([2026 => [1 => '2026-03-08'], 2027 => [1 => '2027-03-07']]);

        app(Importer::class)->import();
        $this->travelTo('2026-12-20 12:00:00');
        app(Importer::class)->import();

        $this->assertSame(1, $this->requestsTo('seasons.json'));
    }

    public function test_does_not_request_rounds_that_have_not_taken_place(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2026 => [1 => '2026-10-25', 2 => '2026-11-01']]);

        app(Importer::class)->import([2026]);

        $this->assertSame(1, $this->requestsTo('2026/1/driverstandings.json'));
        $this->assertSame(0, $this->requestsTo('2026/2/driverstandings.json'));
    }

    public function test_imports_lap_times_only_when_asked(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2024 => [1 => '2024-03-02']]);

        app(Importer::class)->import([2024]);
        $this->assertSame(0, $this->requestsTo('2024/1/laps.json'));

        app(Importer::class)->import([2024], onlyLaps: true);
        $this->assertSame(1, $this->requestsTo('2024/1/laps.json'));
        $this->assertSame(1, $this->requestsTo('2024/results.json'));
    }

    public function test_recent_laps_are_only_those_of_the_current_season(): void
    {
        $this->travelTo('2026-10-26 12:00:00');
        $this->fakeJolpica([2025 => [1 => '2025-03-16'], 2026 => [1 => '2026-03-08', 2 => '2026-10-25', 3 => '2026-11-08']]);

        app(Importer::class)->import([2025, 2026], recentLaps: true);

        $this->assertSame(0, $this->requestsTo('2025/1/laps.json'));
        $this->assertSame(1, $this->requestsTo('2026/1/laps.json'));
        $this->assertSame(1, $this->requestsTo('2026/2/laps.json'));
        $this->assertSame(0, $this->requestsTo('2026/3/laps.json'));
        $this->assertSame(1, $this->requestsTo('2026/results.json'));
    }

    public function test_skips_the_laps_of_a_final_round_that_has_lap_times(): void
    {
        $this->travelTo('2026-11-23 20:00:00');
        $this->fakeJolpica([2026 => [20 => '2026-11-08', 21 => '2026-11-22']]);
        $this->raceWithLapTimes(2026, 20);

        $report = app(Importer::class)->import([2026], onlyLaps: true);

        $this->assertSame(0, $this->requestsTo('2026/20/laps.json'));
        $this->assertSame(1, $this->requestsTo('2026/21/laps.json'));
        $this->assertSame(1, $report['skipped']);
    }

    public function test_refresh_fetches_the_laps_of_a_round_that_has_lap_times(): void
    {
        $this->travelTo('2026-11-23 20:00:00');
        $this->fakeJolpica([2026 => [20 => '2026-11-08']]);
        $this->raceWithLapTimes(2026, 20);

        app(Importer::class)->import([2026], onlyLaps: true, refresh: true);

        $this->assertSame(1, $this->requestsTo('2026/20/laps.json'));
    }

    public function test_fetches_the_laps_of_a_round_with_lap_times_until_it_is_final(): void
    {
        $this->travelTo('2026-11-23 20:00:00');
        $this->fakeJolpica([2026 => [21 => '2026-11-22']]);
        $this->raceWithLapTimes(2026, 21);

        app(Importer::class)->import([2026], onlyLaps: true);

        $this->assertSame(1, $this->requestsTo('2026/21/laps.json'));
    }

    public function test_dry_run_counts_rounds_with_lap_times_as_skipped(): void
    {
        $this->travelTo('2026-11-23 20:00:00');
        $this->fakeJolpica([2026 => [20 => '2026-11-08']]);
        $this->raceWithLapTimes(2026, 20);
        app(Importer::class)->import([2026], onlyLaps: true);

        $report = app(Importer::class)->import([2026], onlyLaps: true, dryRun: true);

        $this->assertSame(['fetched' => 0, 'skipped' => 3, 'planned' => 0], $report);
    }

    public function test_dry_run_counts_requests_without_fetching(): void
    {
        Http::preventStrayRequests();

        $report = app(Importer::class)->import([2024], dryRun: true);

        $this->assertSame(['fetched' => 0, 'skipped' => 0, 'planned' => 2], $report);
        Http::assertNothingSent();
    }
}
