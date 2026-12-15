<?php

namespace Tests\Concerns;

use App\Enums\DriverRole;
use App\Models\ConstructorStanding;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\OofscoreStanding;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonDriver;
use App\Models\SeasonTeam;
use App\Models\Team;

/**
 * Seasons for the Cast and driver pages: teams, drivers in their seats
 * with a nickname, last season's constructors and the OOFscore standings.
 */
trait BuildsCast
{
    use BuildsRaceWeekends;

    protected function team(int $year, string $slug, string $colour = '#2c3a66'): SeasonTeam
    {
        $team = Team::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);

        $seasonId = Season::query()->firstOrCreate(['year' => $year])->id;

        return SeasonTeam::query()->where(['season_id' => $seasonId, 'jolpica_constructor_id' => $slug])->first()
            ?? SeasonTeam::factory()->create([
                'season_id' => $seasonId,
                'team_id' => $team->id,
                'jolpica_constructor_id' => $slug,
                'name' => ucfirst($slug),
                'colour_override' => $colour,
            ]);
    }

    /**
     * A driver in a seat of $team for its season, with $nickname (none when
     * null).
     *
     * @param  array<string, mixed>  $seat
     * @param  array<string, mixed>  $driver
     */
    protected function racer(?string $nickname, SeasonTeam $team, int $number, array $seat = [], array $driver = []): Driver
    {
        $racer = Driver::factory()->create(['permanent_number' => $number, ...$driver]);

        if ($nickname !== null) {
            DriverNickname::factory()->create(['driver_id' => $racer->id, 'nickname' => $nickname, 'motto' => "Motto of {$nickname}"]);
        }

        $this->seat($racer, $team, $number, $seat);

        return $racer;
    }

    /**
     * @param  array<string, mixed>  $seat
     */
    protected function seat(Driver $driver, SeasonTeam $team, int $number, array $seat = []): SeasonDriver
    {
        return SeasonDriver::query()->create([
            'season_id' => $team->season_id,
            'driver_id' => $driver->id,
            'season_team_id' => $team->id,
            'usual_number' => $number,
            'role' => DriverRole::RaceDriver,
            'first_round_number' => 1,
            'last_round_number' => null,
            ...$seat,
        ]);
    }

    /**
     * Last season's final constructors' standings, champion first.
     *
     * @param  list<SeasonTeam>  $teams
     */
    protected function constructorsFinal(int $year, array $teams): Round
    {
        $round = Round::factory()->for(Season::query()->firstOrCreate(['year' => $year]))->create(['round_number' => 24]);

        foreach ($teams as $index => $team) {
            ConstructorStanding::query()->create([
                'round_id' => $round->id,
                'season_team_id' => $team->id,
                'position' => $index + 1,
                'position_text' => (string) ($index + 1),
                'points' => 500 - $index * 10,
                'wins' => 0,
            ]);
        }

        return $round;
    }

    /**
     * The OOFscore standings after $round, leader first.
     *
     * @param  array<int, float|int>  $pointsByDriver  Driver id => points, in standings order
     */
    protected function oofscores(Round $round, array $pointsByDriver): void
    {
        $position = 0;

        foreach ($pointsByDriver as $driverId => $points) {
            OofscoreStanding::factory()->create([
                'season_id' => $round->season_id,
                'round_id' => $round->id,
                'driver_id' => $driverId,
                'points' => $points,
                'position' => ++$position,
            ]);
        }
    }
}
