<?php

namespace Tests\Feature\Achievements;

use App\Enums\SessionType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\StartingGridSlot;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

/**
 * Clipped Wings (OOF): P1 in the qualifying classification, but the driver's
 * own grid penalty or a pit lane start kept them off pole. Early Bird goes
 * to the driver on slot 1 of the starting grid.
 */
class ClippedWingsTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    private Driver $fastest;

    private Driver $starter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->catalogue();
        $this->fastest = Driver::factory()->create(['jolpica_driver_id' => 'antonelli']);
        $this->starter = Driver::factory()->create(['jolpica_driver_id' => 'max_verstappen']);
    }

    /**
     * A weekend like Las Vegas 2026: the fastest qualifier on the given grid
     * slot and Jolpica grid, the second fastest on slot 1 and the winner.
     *
     * @param  array<string, mixed>  $fastestResult
     */
    private function weekend(int $fastestSlot, int $fastestGrid, array $fastestResult = [], ?Round $round = null): Round
    {
        $round ??= $this->round(2024, 21);
        $qualifying = $this->raceSession(SessionType::Qualifying, $round);
        $race = $this->raceSession(SessionType::Race, $round);

        $fastestInQualifying = $this->car($qualifying, 12, null, $this->fastest);
        $starterInQualifying = $this->car($qualifying, 3, null, $this->starter);
        $this->qualifying($fastestInQualifying, 1, 90_000, 89_000, 88_000);
        $this->qualifying($starterInQualifying, 2, 90_100, 89_100, 88_100);
        $this->slot($qualifying, $fastestInQualifying, $fastestSlot);
        $this->slot($qualifying, $starterInQualifying, $fastestSlot === 1 ? 2 : 1);

        $this->resultFor($this->car($race, 3, null, $this->starter), [
            'grid' => $fastestSlot === 1 ? 2 : 1, 'position' => 1, 'position_text' => '1', 'classification_order' => 1, 'points' => 25, 'status' => 'Finished', 'laps_completed' => 50,
        ]);
        $this->resultFor($this->car($race, 12, null, $this->fastest), [
            'grid' => $fastestGrid, 'position' => 4, 'position_text' => '4', 'classification_order' => 4, 'points' => 12, 'status' => 'Finished', 'laps_completed' => 50,
            ...$fastestResult,
        ]);

        return $round;
    }

    private function slot(RaceSession $qualifying, DriverEntry $entry, int $position): void
    {
        StartingGridSlot::factory()->create([
            'race_session_id' => $qualifying->id,
            'driver_number' => $entry->car_number,
            'driver_entry_id' => $entry->id,
            'position' => $position,
        ]);
    }

    /**
     * @return list<array{0: int, 1: string|null}>
     */
    private function awarded(string $key): array
    {
        return $this->awards($key)->map(fn (AchievementAward $award) => [$award->driver_id, $award->detail])->values()->all();
    }

    public function test_the_fastest_qualifier_with_a_grid_penalty_gets_clipped_wings_and_slot_one_gets_early_bird(): void
    {
        $this->runRound($this->weekend(fastestSlot: 6, fastestGrid: 6));

        $this->assertSame([[$this->fastest->id, 'started P6']], $this->awarded('clipped_wings'));
        $this->assertSame([$this->starter->id], $this->awards('early_bird')->pluck('driver_id')->all());
        $this->assertSame('oof', $this->awards('clipped_wings')->sole()->achievement->shelf->value);
    }

    public function test_a_pit_lane_start_counts(): void
    {
        $this->runRound($this->weekend(fastestSlot: 20, fastestGrid: 0));

        $this->assertSame([[$this->fastest->id, 'started from the pit lane']], $this->awarded('clipped_wings'));
        $this->assertSame([$this->starter->id], $this->awards('early_bird')->pluck('driver_id')->all());
    }

    public function test_the_fastest_qualifier_without_a_penalty_gets_early_bird_and_no_clipped_wings(): void
    {
        $this->runRound($this->weekend(fastestSlot: 1, fastestGrid: 1));

        $this->assertSame([], $this->awarded('clipped_wings'));
        $this->assertSame([$this->fastest->id], $this->awards('early_bird')->pluck('driver_id')->all());
    }

    public function test_not_for_a_fastest_qualifier_who_did_not_start(): void
    {
        $this->runRound($this->weekend(fastestSlot: 6, fastestGrid: 6, fastestResult: [
            'position' => null, 'position_text' => 'W', 'is_classified' => false, 'status' => 'Did not start', 'laps_completed' => 0, 'points' => 0,
        ]));

        $this->assertSame([], $this->awarded('clipped_wings'));
    }

    /**
     * A 2021 sprint weekend: the given driver won the sprint.
     */
    private function sprintWon(Round $round, Driver $winner, Driver $other): void
    {
        $sprint = $this->raceSession(SessionType::Sprint, $round);
        $this->resultFor($this->car($sprint, 1, null, $winner), ['grid' => 1, 'position' => 1, 'position_text' => '1', 'classification_order' => 1, 'points' => 3, 'status' => 'Finished', 'laps_completed' => 18]);
        $this->resultFor($this->car($sprint, 2, null, $other), ['grid' => 2, 'position' => 2, 'position_text' => '2', 'classification_order' => 2, 'points' => 2, 'status' => 'Finished', 'laps_completed' => 18]);
    }

    public function test_on_a_2021_sprint_weekend_the_sprint_winner_with_a_grid_penalty_gets_clipped_wings(): void
    {
        // Monza 2021: Bottas fastest in qualifying, won the sprint, engine penalty, started from the back.
        $round = $this->round(2021, 14, ['date' => '2021-09-12']);
        $this->sprintWon($round, $this->fastest, $this->starter);

        $this->runRound($this->weekend(fastestSlot: 19, fastestGrid: 19, round: $round));

        $this->assertSame([[$this->fastest->id, 'started P19']], $this->awarded('clipped_wings'));
    }

    public function test_on_a_2021_sprint_weekend_the_fastest_qualifier_beaten_in_the_sprint_gets_nothing(): void
    {
        // Silverstone 2021: Hamilton fastest in qualifying, Verstappen won the sprint and started first.
        $round = $this->round(2021, 10, ['date' => '2021-07-18']);
        $this->sprintWon($round, $this->starter, $this->fastest);

        $this->runRound($this->weekend(fastestSlot: 2, fastestGrid: 2, round: $round));

        $this->assertSame([], $this->awarded('clipped_wings'));
    }

    public function test_not_on_a_2022_sprint_weekend_where_the_sprint_set_the_grid(): void
    {
        $round = $this->round(2022, 21, ['date' => '2022-11-13']);
        $this->raceSession(SessionType::Sprint, $round);

        $this->runRound($this->weekend(fastestSlot: 8, fastestGrid: 8, round: $round));

        $this->assertSame([], $this->awarded('clipped_wings'));
    }
}
