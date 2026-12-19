<?php

namespace Tests\Concerns;

use App\Enums\RecipientType;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Circuit;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonTeam;
use Carbon\CarbonImmutable;

/**
 * Race weekends for the races pages: practice on Friday, qualifying on
 * Saturday and the race on Sunday (all UTC), with awards on any session.
 */
trait BuildsRaceWeekends
{
    /**
     * Show the hidden pages and fix the current season.
     */
    protected function racesPagesVisible(int $currentSeason = 2027): void
    {
        config(['oof.pages_visible' => true, 'races.current_season' => $currentSeason]);
    }

    /**
     * A round whose race is on $raceDay at 13:00 UTC, practice two days
     * before at 11:30 and qualifying the day before at 14:00.
     */
    protected function weekend(int $year, int $roundNumber, string $raceDay, string $name = 'Monaco Grand Prix', string $shortName = 'Monaco', array $attributes = []): Round
    {
        $season = Season::firstOrCreate(['year' => $year]);
        $race = CarbonImmutable::parse($raceDay, 'UTC');

        $round = Round::factory()->for($season)->create([
            'round_number' => $roundNumber,
            'name' => $name,
            'short_name' => $shortName,
            'date' => $race->toDateString(),
            'time' => '13:00:00',
            'circuit_id' => Circuit::factory()->create(['jolpica_circuit_id' => 'test_'.$year.'_'.$roundNumber])->id,
            ...$attributes,
        ]);

        $this->weekendSession($round, SessionType::Practice1, $race->subDays(2), '11:30:00');
        $this->weekendSession($round, SessionType::Qualifying, $race->subDay(), '14:00:00');
        $this->weekendSession($round, SessionType::Race, $race, '13:00:00');

        return $round;
    }

    protected function weekendSession(Round $round, SessionType $type, CarbonImmutable $day, string $time): RaceSession
    {
        return RaceSession::factory()->for($round)->create(['type' => $type, 'scheduled_date' => $day->toDateString(), 'scheduled_time' => $time]);
    }

    protected function sessionOf(Round $round, SessionType $type): RaceSession
    {
        return $round->raceSessions()->where('type', $type)->firstOrFail();
    }

    /**
     * A final award of $achievement to $driver in the round's $type session.
     */
    protected function stampFor(Achievement $achievement, Round $round, SessionType $type = SessionType::Race, ?Driver $driver = null, array $attributes = []): AchievementAward
    {
        $session = $this->sessionOf($round, $type);
        $driver ??= Driver::factory()->create();
        $entry = DriverEntry::query()->where('race_session_id', $session->id)->where('driver_id', $driver->id)->first()
            ?? DriverEntry::factory()->for($session)->create([
                'car_number' => fake()->numberBetween(1, 99),
                'season_team_id' => SeasonTeam::factory()->create(['season_id' => $round->season_id])->id,
                'driver_id' => $driver->id,
            ]);

        return AchievementAward::factory()->for($achievement)->create([
            'race_session_id' => $session->id,
            'driver_entry_id' => $entry->id,
            'driver_id' => $driver->id,
            ...$attributes,
        ]);
    }

    /**
     * A final team award in the session, with the team's drivers entered
     * for it (an existing entry moves to the team).
     *
     * @param  list<Driver>  $drivers
     */
    protected function teamStamp(Achievement $achievement, Round $round, SeasonTeam $team, array $drivers, SessionType $type = SessionType::Race): AchievementAward
    {
        $session = $this->sessionOf($round, $type);

        foreach ($drivers as $index => $driver) {
            $entry = DriverEntry::query()->where('race_session_id', $session->id)->where('driver_id', $driver->id)->first();

            $entry === null
                ? DriverEntry::factory()->for($session)->create(['driver_id' => $driver->id, 'season_team_id' => $team->id, 'car_number' => $index + 1])
                : $entry->update(['season_team_id' => $team->id, 'car_number' => $index + 1]);
        }

        return AchievementAward::factory()->for($achievement)->create([
            'race_session_id' => $session->id,
            'recipient_type' => RecipientType::Team,
            'team_id' => $team->team_id,
            'season_team_id' => $team->id,
        ]);
    }
}
