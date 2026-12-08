<?php

namespace Tests\Feature\OpenF1;

use App\Enums\OpenF1MatchStatus;
use App\Enums\SessionType;
use App\Models\AchievementAward;
use App\Models\DriverEntry;
use App\Models\OpenF1SessionDriver;
use App\Models\PitLaneVisit;
use App\Models\RaceSession;
use App\Models\RawResponse;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

class LateStopTimesTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    /**
     * What OpenF1 answers now for the pit endpoint, by session key.
     *
     * @var array<int, list<array<string, mixed>>>
     */
    private array $openF1Pit = [];

    protected function setUp(): void
    {
        parent::setUp();

        Date::setTestNow('2026-11-01 12:00:00');
        config(['openf1.min_request_interval_ms' => 0]);
        Http::preventStrayRequests();
        Http::fake(['api.openf1.org/v1/pit*' => fn (Request $request) => Http::response($this->openF1Pit[(int) $request->data()['session_key']] ?? [])]);
    }

    /**
     * A session at 13:00 UTC with OpenF1 data, whose cars each made one pit
     * visit on lap 20 with these stop times (null: not timed yet).
     *
     * @param  list<int|null>  $stopMillis  Per car, numbered from 1
     */
    private function openF1Session(int $roundNumber, string $date, int $sessionKey, array $stopMillis, SessionType $type = SessionType::Race, int $year = 2026): RaceSession
    {
        $round = Round::query()->whereRelation('season', 'year', $year)->where('round_number', $roundNumber)->first()
            ?? $this->round($year, $roundNumber, ['date' => $date, 'time' => '13:00:00', 'openf1_meeting_key' => 1200 + $roundNumber]);
        $session = RaceSession::factory()->for($round)->create(['type' => $type, 'scheduled_date' => $date, 'scheduled_time' => '13:00:00', 'openf1_session_key' => $sessionKey]);

        foreach ($stopMillis as $index => $millis) {
            $number = $index + 1;
            $entry = $this->car($session, $number);
            $this->resultFor($entry, ['position' => $number, 'position_text' => (string) $number, 'status' => 'Finished', 'laps_completed' => 57]);
            OpenF1SessionDriver::factory()->for($session)->create(['driver_number' => $number, 'driver_entry_id' => $entry->id, 'match_status' => OpenF1MatchStatus::Matched]);
            PitLaneVisit::factory()->create(['race_session_id' => $session->id, 'driver_number' => $number, 'driver_entry_id' => $entry->id, 'lap_number' => 20, 'entered_at' => "{$date} 14:0{$number}:00", 'lane_duration_millis' => 22_000, 'stop_duration_millis' => $millis]);
        }

        return $session;
    }

    /**
     * OpenF1's pit rows for the session's visits, with these stop times.
     *
     * @param  list<int|null>  $stopMillis  Per car, numbered from 1
     */
    private function openF1Answers(RaceSession $session, array $stopMillis): void
    {
        $date = $session->scheduled_date->format('Y-m-d');

        $this->openF1Pit[$session->openf1_session_key] = array_map(fn (int $index, ?int $millis) => [
            'session_key' => $session->openf1_session_key,
            'meeting_key' => $session->round->openf1_meeting_key,
            'driver_number' => $index + 1,
            'date' => "{$date}T14:0".($index + 1).':00+00:00',
            'lap_number' => 20,
            'lane_duration' => 22.0,
            'pit_duration' => 22.0,
            'stop_duration' => $millis === null ? null : $millis / 1000,
        ], array_keys($stopMillis), $stopMillis);
    }

    private function pitRequestsFor(RaceSession $session): int
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), "/v1/pit?session_key={$session->openf1_session_key}"))->count();
    }

    public function test_fetches_again_only_the_pit_data_of_recent_races_and_sprints_that_are_not_fully_timed(): void
    {
        $untimedRace = $this->openF1Session(10, '2026-10-25', 11396, [2_400, null]);
        $untimedSprint = $this->openF1Session(10, '2026-10-24', 11391, [null], SessionType::Sprint);
        $timedRace = $this->openF1Session(9, '2026-10-18', 11388, [2_500, 2_600]);
        $oldRace = $this->openF1Session(2, '2026-08-30', 11240, [null]);
        $qualifying = $this->openF1Session(10, '2026-10-24', 11392, [null], SessionType::Qualifying);
        $this->openF1Answers($untimedRace, [2_400, 3_100]);
        $this->openF1Answers($untimedSprint, [null]);
        $this->openF1Answers($oldRace, [2_700]);

        Date::setTestNow('2026-11-04 03:35:00');
        $this->artisan('oof:import:stop-times')
            ->expectsOutputToContain('2026 R10 Miami Grand Prix race: 2 of 2 visits timed (was 1)')
            ->expectsOutputToContain('3 race and sprint sessions checked, 1 fully timed, 0 in closed seasons, 2 fetched again; 1 stop times added.')
            ->assertSuccessful();

        $this->assertSame([1, 1, 0, 0, 0], array_map(fn (RaceSession $session) => $this->pitRequestsFor($session), [$untimedRace, $untimedSprint, $timedRace, $oldRace, $qualifying]));
        Http::assertNotSent(fn (Request $request) => ! str_contains($request->url(), '/v1/pit?'));
        $this->assertSame(3_100, PitLaneVisit::query()->where('race_session_id', $untimedRace->id)->where('driver_number', 2)->sole()->stop_duration_millis);
        $this->assertNull(PitLaneVisit::query()->where('race_session_id', $oldRace->id)->sole()->stop_duration_millis);
    }

    public function test_leaves_a_closed_season_alone(): void
    {
        $race = $this->openF1Session(10, '2026-10-25', 11396, [null]);
        $this->openF1Answers($race, [2_400]);
        Season::query()->where('year', 2026)->update(['oofscore_closed_at' => now()]);

        Date::setTestNow('2026-11-04 03:35:00');
        $this->artisan('oof:import:stop-times')
            ->expectsOutputToContain('1 race and sprint sessions checked, 0 fully timed, 1 in closed seasons, 0 fetched again; 0 stop times added.')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_an_unchanged_answer_touches_no_pit_visit(): void
    {
        $race = $this->openF1Session(10, '2026-10-25', 11396, [2_400, null]);
        $this->openF1Answers($race, [2_400, null]);
        Date::setTestNow('2026-11-04 03:35:00');
        $this->artisan('oof:import:stop-times')->assertSuccessful();

        Date::setTestNow('2026-11-11 03:35:00');
        $this->artisan('oof:import:stop-times')
            ->expectsOutputToContain('1 of 2 visits timed (was 1)')
            ->assertSuccessful();

        $this->assertSame(2, $this->pitRequestsFor($race));
        $this->assertTrue(PitLaneVisit::query()->where('race_session_id', $race->id)->max('updated_at') < '2026-11-11');
        $this->assertSame(0, RawResponse::query()->pendingNormalization()->count());
    }

    public function test_stop_times_filled_in_late_re_decide_the_race_weekend_and_season(): void
    {
        $this->catalogue();
        $race = $this->openF1Session(1, '2026-11-08', 11500, [null, null]);
        [, $second] = DriverEntry::query()->where('race_session_id', $race->id)->orderBy('car_number')->get()->all();

        // The first hourly run after the race is final decides it, and the season, without stop times.
        Date::setTestNow('2026-11-09 16:50:00');
        $this->artisan('oof:achievements', ['--changed' => true, '--stale' => true])->expectsOutputToContain('1 sessions, 1 weekends, 1 seasons')->assertSuccessful();
        $this->assertSame(0, $this->pitStopAwards()->count());

        // Ten days later OpenF1 has filled them in.
        $this->openF1Answers($race, [2_300, 3_400]);
        Date::setTestNow('2026-11-18 03:35:00');
        $this->artisan('oof:import:stop-times')->expectsOutputToContain('2 stop times added.')->assertSuccessful();

        Date::setTestNow('2026-11-18 03:50:00');
        $this->artisan('oof:achievements', ['--changed' => true, '--stale' => true])->expectsOutputToContain('1 sessions, 1 weekends, 1 seasons')->assertSuccessful();

        $this->assertSame(['fine_dining' => $second->id], $this->pitStopAwards()->all());

        // The week after, nothing changed: nothing is decided again.
        Date::setTestNow('2026-11-18 04:50:00');
        $this->artisan('oof:achievements', ['--changed' => true, '--stale' => true])->expectsOutputToContain('0 sessions, 0 weekends, 0 seasons')->assertSuccessful();
    }

    public function test_closing_a_season_fetches_its_late_stop_times_and_shows_the_timing_per_grand_prix(): void
    {
        $this->catalogue();
        $wellTimed = $this->openF1Session(1, '2026-03-08', 11234, [2_400, 2_500]);
        $poorlyTimed = $this->openF1Session(2, '2026-03-15', 11245, [null, null]);
        $this->openF1Answers($poorlyTimed, [2_600, null]);

        Date::setTestNow('2026-12-31 12:00:00');
        $this->artisan('oof:oofscore:close', ['season' => 2026])
            ->expectsOutputToContain('1 of 2 visits timed (was 0)')
            ->expectsTable(['Round', 'Grand Prix', 'Pit visits', 'Timed', 'Share'], [[1, 'Miami Grand Prix', 2, 2, '100%'], [2, 'Miami Grand Prix', 2, 1, '50%']])
            ->expectsOutputToContain('2 of 2 Grands Prix have no Jolpica pit stops, so Slow Food names them as without pit data: Miami Grand Prix, Miami Grand Prix.')
            ->expectsConfirmation('Close 2026? Its OOFscore and award points are frozen for good.', 'no')
            ->assertFailed();

        $this->assertSame(0, $this->pitRequestsFor($wellTimed));
        $this->assertSame(1, $this->pitRequestsFor($poorlyTimed));
        $this->assertNull(Season::query()->where('year', 2026)->sole()->oofscore_closed_at);
    }

    public function test_runs_weekly_midweek_before_the_achievements_run(): void
    {
        $stopTimes = collect(app(Schedule::class)->events())->sole(fn (Event $event) => str_contains($event->command, 'oof:import:stop-times'));

        $this->assertSame('35 3 * * 3', $stopTimes->expression);
        $this->assertTrue($stopTimes->withoutOverlapping);
    }

    /**
     * @return Collection<string, int> The driver entry of each award that reads OpenF1's stop times
     */
    private function pitStopAwards(): Collection
    {
        return AchievementAward::query()
            ->with('achievement')
            ->whereHas('achievement', fn (Builder $query) => $query->whereIn('key', ['table_for_one', 'fine_dining']))
            ->get()
            ->mapWithKeys(fn (AchievementAward $award) => [$award->achievement->key => $award->driver_entry_id])
            ->sortKeys();
    }
}
