<?php

namespace Tests\Feature\Achievements;

use App\Achievements\AchievementEngine;
use App\Achievements\OofScoreStandings;
use App\Enums\AchievementShelf;
use App\Enums\RecipientType;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\DriverStanding;
use App\Models\LapTime;
use App\Models\MomentSensitivity;
use App\Models\PitLaneVisit;
use App\Models\PitStop;
use App\Models\RaceSession;
use App\Models\Season;
use App\Models\SeasonTeam;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

/**
 * The fourteen season Oofies of Phase 12e, each on a tiny season: ties
 * shared, minimums, the every-Grand-Prix rules with a missed round, Slow
 * Food's time lost and the races it names, Always the Bridesmaid by the
 * standings, the OOF side absent before 2023 and the glory side present in
 * 1990.
 */
class SeasonOofiesTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->catalogue();
    }

    private function race(int $year, int $roundNumber): RaceSession
    {
        $race = $this->raceSession(SessionType::Race, $this->round($year, $roundNumber, ['date' => sprintf('%d-0%d-01', $year, $roundNumber)]));
        $race->update(['achievements_checked_at' => now()]);

        return $race;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function finish(RaceSession $race, int $number, Driver $driver, int $position, array $result = [], ?SeasonTeam $team = null): DriverEntry
    {
        $entry = $this->car($race, $number, $team, $driver);
        $this->resultFor($entry, ['position' => $position, 'position_text' => (string) $position, 'classification_order' => $position, 'grid' => $position, 'status' => 'Finished', 'laps_completed' => 50, 'points' => max(0, 11 - $position), ...$result]);

        return $entry;
    }

    /**
     * @return array<string, mixed>
     */
    private function retirement(string $status = 'Engine'): array
    {
        return ['position' => null, 'position_text' => 'R', 'is_classified' => false, 'status' => $status, 'laps_completed' => 20, 'points' => 0];
    }

    private function runSeason(int $year): void
    {
        $season = Season::firstWhere('year', $year);
        app(OofScoreStandings::class)->rebuild($season);
        app(AchievementEngine::class)->runSeason($season, now: CarbonImmutable::parse("{$year}-12-31"));
    }

    /**
     * @return list<int>
     */
    private function winners(string $key): array
    {
        return $this->awards($key)->pluck('driver_id')->sort()->values()->all();
    }

    /**
     * @return array{0: Driver, 1: Driver, 2: Driver}
     */
    private function drivers(): array
    {
        return Driver::factory()->count(3)->create()->sortBy('id')->values()->all();
    }

    public function test_creature_of_habit_is_most_wins_and_a_tie_is_shared(): void
    {
        [$alice, $bob, $carol] = $this->drivers();
        $this->finish($this->race(2024, 1), 1, $alice, 1);
        $this->finish($this->race(2024, 2), 2, $bob, 1);
        $third = $this->race(2024, 3);
        $this->finish($third, 1, $alice, 1);
        $this->finish($third, 3, $carol, 2);

        $this->runSeason(2024);
        $this->assertSame([$alice->id], $this->winners('creature_of_habit'));
        $this->assertSame('2 wins', $this->awards('creature_of_habit')->sole()->detail);
        $this->assertSame([AchievementShelf::Oofies, 0], [$this->awards('creature_of_habit')->sole()->shelf, $this->awards('creature_of_habit')->sole()->points]);

        $this->finish($this->race(2024, 4), 2, $bob, 1);
        $this->runSeason(2024);
        $this->assertSame([$alice->id, $bob->id], $this->winners('creature_of_habit'));
    }

    public function test_morning_person_counts_qualifying_poles_and_the_glory_side_reaches_back_to_1990(): void
    {
        [$alice, $bob] = $this->drivers();

        foreach ([1, 2] as $roundNumber) {
            $race = $this->race(2024, $roundNumber);
            $qualifying = $this->raceSession(SessionType::Qualifying, $race->round);
            $this->qualifying($this->car($qualifying, 1, null, $alice), 1, 80_000);
            $this->qualifying($this->car($qualifying, 2, null, $bob), 2, 80_100);
            $this->finish($race, 1, $alice, 1);
        }

        $this->runSeason(2024);
        $this->assertSame([$alice->id], $this->winners('morning_person'));
        $this->assertSame('2 poles', $this->awards('morning_person')->sole()->detail);

        // 1990: no qualifying data, so grid 1 is the pole.
        $old = $this->race(1990, 1);
        $this->finish($old, 2, $bob, 2, ['grid' => 1]);
        $this->finish($old, 1, $alice, 1, ['grid' => 2]);
        $this->runSeason(1990);
        $this->assertSame([$bob->id], AchievementAward::query()->whereRelation('achievement', 'key', 'morning_person')->whereRelation('season', 'year', 1990)->pluck('driver_id')->all());
    }

    public function test_room_with_a_view_is_most_podiums_and_a_sprint_does_not_count(): void
    {
        [$alice, $bob] = $this->drivers();
        $first = $this->race(2024, 1);
        $this->finish($first, 1, $alice, 3);
        $this->finish($first, 2, $bob, 4);
        $sprint = $this->raceSession(SessionType::Sprint, $first->round);
        $this->finish($sprint, 2, $bob, 1);
        $final = $this->race(2024, 2);
        $this->finish($final, 2, $bob, 5);
        $sprintTwo = $this->raceSession(SessionType::Sprint, $final->round);
        $this->finish($sprintTwo, 2, $bob, 2);

        $this->runSeason(2024);

        $this->assertSame([$alice->id], $this->winners('room_with_a_view'));
    }

    public function test_follow_the_leader_is_most_laps_led_from_1996(): void
    {
        [$alice, $bob] = $this->drivers();
        $race = $this->race(2024, 1);
        $leader = $this->finish($race, 1, $alice, 2, ['laps_completed' => 3]);
        $winner = $this->finish($race, 2, $bob, 1, ['laps_completed' => 3]);

        foreach ([1 => [1, 2], 2 => [1, 2], 3 => [2, 1]] as $lap => [$leaderPosition, $winnerPosition]) {
            LapTime::create(['driver_entry_id' => $leader->id, 'lap' => $lap, 'position' => $leaderPosition, 'time_millis' => 90_000]);
            LapTime::create(['driver_entry_id' => $winner->id, 'lap' => $lap, 'position' => $winnerPosition, 'time_millis' => 90_000]);
        }

        $this->runSeason(2024);
        $this->assertSame([$alice->id], $this->winners('follow_the_leader'));
        $this->assertSame('2 laps led', $this->awards('follow_the_leader')->sole()->detail);

        $this->finish($this->race(1990, 1), 1, $alice, 1);
        $this->runSeason(1990);
        $this->assertFalse(AchievementAward::query()->whereRelation('achievement', 'key', 'follow_the_leader')->whereRelation('season', 'year', 1990)->exists());
    }

    public function test_stampede_and_backpedal_add_up_gains_and_losses_of_classified_finishers_only(): void
    {
        [$alice, $bob, $carol] = $this->drivers();
        $first = $this->race(2024, 1);
        $this->finish($first, 1, $alice, 2, ['grid' => 12]);       // +10
        $this->finish($first, 2, $bob, 5, ['grid' => 1]);          // -4
        $this->finish($first, 3, $carol, 0, ['grid' => 2, ...$this->retirement()]);
        $final = $this->race(2024, 2);
        $this->finish($final, 1, $alice, 8, ['grid' => 3]);        // -5: a loss does not take away a gain
        $this->finish($final, 2, $bob, 3, ['grid' => 6]);          // +3
        $this->finish($final, 3, $carol, 20, ['grid' => 1]);       // -19

        $this->runSeason(2024);

        $this->assertSame([$alice->id], $this->winners('stampede'));
        $this->assertSame('10 places gained', $this->awards('stampede')->sole()->detail);
        $this->assertSame([$carol->id], $this->winners('backpedal'));
        $this->assertSame('19 places lost', $this->awards('backpedal')->sole()->detail);
    }

    /**
     * Two races of 2025, Monaco and Canada, each with a red and a blue car
     * that finish 50 laps.
     *
     * @return array{0: SeasonTeam, 1: SeasonTeam, 2: list<DriverEntry>}
     */
    private function pitStopSeason(): array
    {
        $races = [$this->race(2025, 1), $this->race(2025, 2)];
        $races[0]->round->update(['short_name' => 'Monaco']);
        $races[1]->round->update(['short_name' => 'Canada']);
        $red = SeasonTeam::factory()->create(['season_id' => $races[0]->round->season_id]);
        $blue = SeasonTeam::factory()->create(['season_id' => $races[0]->round->season_id]);
        $cars = [];

        foreach ($races as $index => $race) {
            $cars[] = $this->finish($race, 1, Driver::factory()->create(), 1, team: $red);
            $cars[] = $this->finish($race, 2, Driver::factory()->create(), 2, team: $blue);
        }

        return [$red, $blue, $cars];
    }

    private function pitStop(DriverEntry $car, int $lap, int $millis): void
    {
        PitStop::create(['driver_entry_id' => $car->id, 'stop' => PitStop::query()->where('driver_entry_id', $car->id)->count() + 1, 'lap' => $lap, 'duration_millis' => $millis]);
    }

    public function test_slow_food_is_the_most_time_lost_against_the_races_median_stop_and_fastest_food_is_never_detected(): void
    {
        [$red, $blue, [$redOne, $blueOne, $redTwo, $blueTwo]] = $this->pitStopSeason();
        // Monaco's long pit lane: median 30.2 s, blue's 40.0 s stop loses 9.8 s.
        $this->pitStop($redOne, 20, 30_000);
        $this->pitStop($blueOne, 20, 30_200);
        $this->pitStop($blueOne, 30, 40_000);
        // Canada's short one: median 18.4 s, red's 33.0 s stop loses 14.6 s.
        $this->pitStop($redTwo, 20, 18_000);
        $this->pitStop($blueTwo, 20, 18_400);
        $this->pitStop($redTwo, 30, 33_000);

        $this->runSeason(2025);

        $this->assertCount(0, $this->awards('fastest_food'));
        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame([RecipientType::Team, $red->id], [$slowest->recipient_type, $slowest->season_team_id]);
        $this->assertSame("+14.6 s · {$redTwo->driver->family_name}, Canada", $slowest->detail);
    }

    public function test_a_fastest_food_awarded_by_hand_survives_every_run(): void
    {
        [$red, , [$redOne, $blueOne]] = $this->pitStopSeason();
        $this->pitStop($redOne, 20, 22_000);
        $this->pitStop($blueOne, 20, 25_000);
        $award = AchievementAward::awardSeasonByHand(Achievement::firstWhere('key', 'fastest_food'), $red, User::factory()->create(), '1.91 s · Lawson, Qatar GP');
        $stored = $award->fresh()->getAttributes();

        $this->runSeason(2025);
        $this->artisan('oof:achievements', ['--season' => [2025]])->assertSuccessful();
        $this->artisan('oof:achievements', ['--changed' => true, '--stale' => true])->assertSuccessful();
        config(['achievements.engine_version' => 'changed']);
        $this->artisan('oof:achievements', ['--stale' => true])->expectsOutputToContain('1 seasons')->assertSuccessful();
        $this->artisan('oof:oofscore')->assertSuccessful();

        $this->assertSame($stored, $this->awards('fastest_food')->sole()->getAttributes());
        $this->assertCount(1, $this->awards('slow_food'));
        $this->assertNull($award->fresh()->round_id, 'Without a round it never reaches the OOFscore.');
    }

    public function test_slow_food_leaves_out_stops_under_a_red_flag_and_stops_that_served_a_penalty(): void
    {
        [, $blue, [$redOne, $blueOne, $redTwo, $blueTwo]] = $this->pitStopSeason();
        $race = $redOne->raceSession;
        $this->message($race, 'FIA STEWARDS: 5 SECOND TIME PENALTY FOR CAR 1 (RED) - CAUSING A COLLISION', ['lap_number' => 10]);
        $this->pitStop($redOne, 15, 35_000);                       // served the time penalty
        $this->message($race, 'FIA STEWARDS: 10 SECOND STOP/GO PENALTY FOR CAR 2 (BLU) - UNSAFE RELEASE', ['lap_number' => 25]);
        $this->pitStop($blueOne, 26, 40_000);                      // the stop-go
        $this->message($race, 'RED FLAG', ['lap_number' => 40, 'flag' => 'RED', 'category' => 'Flag']);
        $this->pitStop($redOne, 40, 1_500_000);                    // waiting in the pit lane
        $this->pitStop($blueOne, 39, 1_400_000);                   // a lap behind the leader
        $this->pitStop($redOne, 30, 22_000);
        $this->pitStop($blueOne, 20, 22_000);
        $this->pitStop($blueOne, 35, 26_000);
        $this->pitStop($redTwo, 20, 22_000);
        $this->pitStop($blueTwo, 20, 22_000);

        $this->runSeason(2025);

        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame([$blue->id, "+4.0 s · {$blueOne->driver->family_name}, Monaco"], [$slowest->season_team_id, $slowest->detail]);
    }

    public function test_slow_food_leaves_out_a_stop_the_car_never_raced_on_from_and_a_garage_visit_but_counts_a_repair_at_the_box(): void
    {
        [, $blue, [$redOne, $blueOne, $redTwo, $blueTwo]] = $this->pitStopSeason();
        // Red parked in the garage on lap 13, came out to serve a penalty on lap 14 and retired after lap 15: no racing lap after either stop.
        $redOne->result->update(['laps_completed' => 15, 'position' => null, 'position_text' => 'R', 'is_classified' => false, 'status' => 'Retired']);
        $this->pitStop($redOne, 13, 2_400_000);
        $this->pitStop($redOne, 14, 30_000);
        // Blue lost four minutes being repaired on lap 10 and raced on to the flag.
        $this->pitStop($blueOne, 10, 262_150);
        $this->pitStop($blueOne, 25, 22_000);
        $this->pitStop($blueOne, 35, 22_200);
        $this->pitStop($blueOne, 45, 22_100);
        $this->pitStop($redTwo, 20, 22_000);
        $this->pitStop($blueTwo, 20, 22_400);
        $this->pitStop($redTwo, 30, 500_000);                      // +7:58 in the garage: no pit stop

        $this->runSeason(2025);

        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame([$blue->id, "+4:00.0 · {$blueOne->driver->family_name}, Monaco"], [$slowest->season_team_id, $slowest->detail]);
    }

    public function test_the_seasons_slow_food_is_always_one_of_its_fine_dining_stops(): void
    {
        [, , [$redOne, $blueOne, $redTwo, $blueTwo]] = $this->pitStopSeason();
        $sprint = $this->raceSession(SessionType::Sprint, $redOne->raceSession->round);
        $redSprint = $this->finish($sprint, 1, $redOne->driver, 1, ['laps_completed' => 19], $redOne->seasonTeam);
        PitLaneVisit::factory()->create(['race_session_id' => $sprint->id, 'driver_number' => 1, 'driver_entry_id' => $redSprint->id, 'lap_number' => 10, 'entered_at' => '2025-01-01 20:20:00', 'lane_duration_millis' => 31_000]);
        foreach ([[$redOne, 20, 22_000], [$blueOne, 20, 22_200], [$blueOne, 30, 40_000], [$redTwo, 20, 18_000], [$blueTwo, 20, 18_400], [$redTwo, 30, 51_000], [$blueTwo, 35, 700_000]] as [$car, $lap, $millis]) {
            $this->pitStop($car, $lap, $millis);
        }

        foreach ([$redOne, $redTwo] as $car) {
            $this->runRound($car->raceSession->round, CarbonImmutable::parse('2025-12-31'));
        }
        $this->runSeason(2025);

        // Monaco: blue +17.8 s beats the sprint's +8.8 s; Canada: red +32.6 s, blue's +11:21.6 is a garage visit.
        $this->assertEqualsCanonicalizing(['+17.8 s · Monaco', '+32.6 s · Canada'], $this->awards('fine_dining')->pluck('detail')->all());
        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame("+32.6 s · {$redTwo->driver->family_name}, Canada", $slowest->detail);

        foreach ($this->awards('slow_food') as $award) {
            [$lost, $rest] = explode(' · ', $award->detail, 2);
            [$driver, $race] = explode(', ', $rest, 2);
            $this->assertTrue(
                $this->awards('fine_dining')->contains(fn (AchievementAward $fineDining) => $fineDining->driver?->family_name === $driver && $fineDining->detail === "{$lost} · {$race}"),
                "Slow Food {$award->detail} is no Fine Dining stop.",
            );
        }
    }

    public function test_a_race_without_jolpica_pit_data_is_named_and_the_season_is_still_decided(): void
    {
        [$red, , [$redOne, $blueOne]] = $this->pitStopSeason();
        $this->pitStop($redOne, 20, 25_000);
        $this->pitStop($blueOne, 20, 22_000);
        $this->pitStop($blueOne, 30, 22_400);

        $this->runSeason(2025);

        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame([$red->id, "+2.6 s · {$redOne->driver->family_name}, Monaco · no pit data: Canada"], [$slowest->season_team_id, $slowest->detail]);
        $this->assertStringContainsString('Left out as not measured: Round 2 Race.', $slowest->evidence['note']);
    }

    public function test_a_sprint_stop_is_measured_from_openf1_against_its_grand_prixs_median(): void
    {
        [$red, , [$redOne, $blueOne, $redTwo, $blueTwo]] = $this->pitStopSeason();
        $sprint = $this->raceSession(SessionType::Sprint, $redOne->raceSession->round);
        $sprint->update(['achievements_checked_at' => now()]);
        $redSprint = $this->finish($sprint, 1, $redOne->driver, 1, ['laps_completed' => 19], $redOne->seasonTeam);
        $blueSprint = $this->finish($sprint, 2, $blueOne->driver, 2, ['laps_completed' => 19], $blueOne->seasonTeam);
        foreach ([[$redSprint, 60_000, '20:20:00'], [$blueSprint, 60_000, '20:21:00']] as [$car, $lane, $at]) {
            PitLaneVisit::factory()->create(['race_session_id' => $sprint->id, 'driver_number' => $car->car_number, 'driver_entry_id' => $car->id, 'lap_number' => 10, 'entered_at' => "2025-01-01 {$at}", 'lane_duration_millis' => $lane, 'stop_duration_millis' => null]);
        }
        PitLaneVisit::query()->where('driver_entry_id', $blueSprint->id)->update(['lane_duration_millis' => 23_000]);
        $this->pitStop($redOne, 20, 22_000);
        $this->pitStop($blueOne, 20, 22_000);
        $this->pitStop($redTwo, 20, 22_000);
        $this->pitStop($blueTwo, 20, 24_000);

        $this->runSeason(2025);

        // The sprint's own median would be 41.5 s; the Grand Prix's normal stop is 22.0 s.
        $slowest = $this->awards('slow_food')->sole();
        $this->assertSame([$red->id, "+38.0 s · {$redOne->driver->family_name}, Monaco sprint"], [$slowest->season_team_id, $slowest->detail]);
    }

    public function test_perfect_attendance_needs_points_in_every_grand_prix(): void
    {
        [$alice, $bob, $carol] = $this->drivers();
        $first = $this->race(2024, 1);
        $this->finish($first, 1, $alice, 1);
        $this->finish($first, 2, $bob, 2);
        $final = $this->race(2024, 2);
        $this->finish($final, 1, $alice, 3);
        $this->finish($final, 2, $bob, 12, ['points' => 0]);
        // Carol missed the first round.
        $this->finish($final, 3, $carol, 1);

        $this->runSeason(2024);

        $this->assertSame([$alice->id], $this->winners('perfect_attendance'));
        $this->assertSame('points in all 2 Grands Prix', $this->awards('perfect_attendance')->sole()->detail);
    }

    public function test_like_a_metronome_needs_every_flag_and_a_classified_retirement_breaks_it(): void
    {
        [$alice, $bob, $carol] = $this->drivers();
        $first = $this->race(2024, 1);
        $this->finish($first, 1, $alice, 1);
        $this->finish($first, 2, $bob, 2, ['status' => '+1 Lap']);
        $this->finish($first, 3, $carol, 3);
        $final = $this->race(2024, 2);
        $this->finish($final, 1, $alice, 1);
        $this->finish($final, 2, $bob, 2);
        // Classified at 90% distance with a failure: still a retirement.
        $this->finish($final, 3, $carol, 14, ['status' => 'Engine']);

        $this->runSeason(2024);

        $this->assertSame([$alice->id, $bob->id], $this->winners('like_a_metronome'));
    }

    public function test_homebody_leaves_out_sensitive_weekends_and_the_oof_side_is_absent_before_2023(): void
    {
        [$alice, $bob] = $this->drivers();
        $first = $this->race(2024, 1);
        $this->finish($first, 1, $alice, 0, $this->retirement('Accident'));
        $this->finish($first, 2, $bob, 1);
        $final = $this->race(2024, 2);
        $this->finish($final, 1, $alice, 0, $this->retirement());
        $this->finish($final, 2, $bob, 0, $this->retirement('Gearbox'));
        MomentSensitivity::factory()->create(['round_id' => $first->round_id]);

        $this->runSeason(2024);
        $this->assertSame([$alice->id, $bob->id], $this->winners('homebody'));

        $old = $this->race(2022, 1);
        $this->finish($old, 1, $alice, 0, $this->retirement());
        $this->runSeason(2022);
        $this->assertFalse(AchievementAward::query()->whereRelation('achievement', 'key', 'homebody')->whereRelation('season', 'year', 2022)->exists());
    }

    public function test_usual_suspect_counts_penalties_in_races_and_qualifying(): void
    {
        [$alice, $bob] = $this->drivers();
        $race = $this->race(2024, 1);
        $this->finish($race, 4, $alice, 3);
        $this->finish($race, 81, $bob, 4);
        $qualifying = $this->raceSession(SessionType::Qualifying, $race->round);
        $this->car($qualifying, 4, null, $alice);
        $this->message($race, 'FIA STEWARDS: 5 SECOND TIME PENALTY FOR CAR 4 (NOR) - CAUSING A COLLISION');
        $this->message($race, 'FIA STEWARDS: 10 SECOND TIME PENALTY FOR CAR 81 (PIA) - SPEEDING IN THE PIT LANE');
        $this->message($qualifying, 'FIA STEWARDS: 3 PLACE GRID PENALTY FOR CAR 4 (NOR) - IMPEDING');

        $this->runSeason(2024);

        $this->assertSame([$alice->id], $this->winners('usual_suspect'));
        $this->assertSame('2 penalties', $this->awards('usual_suspect')->sole()->detail);
    }

    public function test_best_in_show_is_most_races_lapped_with_laps_down_as_the_tie_break(): void
    {
        [$alice, $bob, $carol] = $this->drivers();

        foreach ([1, 2] as $roundNumber) {
            $race = $this->race(2024, $roundNumber);
            $this->finish($race, 9, Driver::factory()->create(), 1);
            $this->finish($race, 1, $alice, 2, ['status' => '+1 Lap']);
            $this->finish($race, 2, $bob, 3, ['status' => $roundNumber === 1 ? '+2 Laps' : '+1 Lap']);
            $this->finish($race, 3, $carol, 4, ['status' => $roundNumber === 1 ? '+4 Laps' : 'Finished']);
        }

        $this->runSeason(2024);

        $this->assertSame([$bob->id], $this->winners('best_in_show'));
        $this->assertSame('2 races lapped', $this->awards('best_in_show')->sole()->detail);
    }

    public function test_always_the_bridesmaid_is_the_best_in_the_standings_without_a_podium(): void
    {
        [$alice, $bob, $carol] = $this->drivers();
        $race = $this->race(2024, 1);
        $this->finish($race, 1, $alice, 1);
        $this->finish($race, 2, $bob, 4);
        $this->finish($race, 3, $carol, 5);

        foreach ([[$alice, 1, 25], [$bob, 2, 12], [$carol, 3, 10]] as [$driver, $position, $points]) {
            DriverStanding::create(['round_id' => $race->round_id, 'driver_id' => $driver->id, 'position' => $position, 'position_text' => (string) $position, 'points' => $points, 'wins' => 0]);
        }

        $this->runSeason(2024);

        $award = $this->awards('always_the_bridesmaid')->sole();
        $this->assertSame([$bob->id, 'P2 · 12 points'], [$award->driver_id, $award->detail]);
    }
}
