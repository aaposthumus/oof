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
 * The pole is the driver on slot 1 of the starting grid, else the driver
 * config/official_poles.php names, else P1 in qualifying (decided by the
 * owner on 1 December 2026, see Poles). Every pole achievement follows it.
 */
class StartingGridPoleTest extends TestCase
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
     * Qualifying with the fastest driver P1 and the starter P2; with a grid,
     * the starter is on slot 1 and the fastest on slot 6.
     *
     * @return array{0: DriverEntry, 1: DriverEntry}
     */
    private function qualifyingSession(Round $round, SessionType $type = SessionType::Qualifying, bool $withGrid = true): array
    {
        $session = $this->raceSession($type, $round);
        $fastest = $this->car($session, 12, null, $this->fastest);
        $starter = $this->car($session, 3, null, $this->starter);
        $this->qualifying($fastest, 1, 90_000);
        $this->qualifying($starter, 2, 90_100);

        if ($withGrid) {
            $this->slot($session, $starter, 1);
            $this->slot($session, $fastest, 6);
        }

        return [$fastest, $starter];
    }

    private function slot(RaceSession $session, DriverEntry $entry, int $position): void
    {
        StartingGridSlot::factory()->create(['race_session_id' => $session->id, 'driver_number' => $entry->car_number, 'driver_entry_id' => $entry->id, 'position' => $position]);
    }

    /**
     * @return list<int>
     */
    private function firstPoleDrivers(): array
    {
        return $this->awards('first_time_for_everything')
            ->filter(fn (AchievementAward $award) => str_contains((string) $award->detail, 'First pole'))
            ->pluck('driver_id')
            ->values()
            ->all();
    }

    public function test_peaked_too_soon_follows_slot_one(): void
    {
        $round = $this->round(2024, 21);
        $this->qualifyingSession($round);
        $race = $this->raceSession(SessionType::Race, $round);
        $this->resultFor($this->car($race, 12, null, $this->fastest), ['grid' => 6, 'position' => 1, 'position_text' => '1', 'classification_order' => 1, 'points' => 25, 'status' => 'Finished', 'laps_completed' => 50]);
        $this->resultFor($this->car($race, 3, null, $this->starter), ['grid' => 1, 'position' => 5, 'position_text' => '5', 'classification_order' => 5, 'points' => 10, 'status' => 'Finished', 'laps_completed' => 50]);

        $this->runEngine($race);

        $this->assertSame([$this->starter->id], $this->awards('peaked_too_soon')->pluck('driver_id')->all());
    }

    public function test_a_first_pole_is_slot_one_and_an_earlier_slot_one_counts_as_a_pole(): void
    {
        $earlier = $this->round(2024, 20, ['date' => '2024-04-21']);
        $this->qualifyingSession($earlier);
        $this->runEngine(RaceSession::query()->where('round_id', $earlier->id)->sole());

        $this->assertSame([$this->starter->id], $this->firstPoleDrivers());

        // Next round, the starter is P1 without a grid: not a first pole any more. The fastest's earlier P1 was no pole, so nothing yet.
        $later = $this->round(2024, 21);
        $session = $this->raceSession(SessionType::Qualifying, $later);
        $this->qualifying($this->car($session, 3, null, $this->starter), 1, 90_000);
        $this->qualifying($this->car($session, 12, null, $this->fastest), 2, 90_100);
        $this->runEngine($session);

        $this->assertSame([$this->starter->id], $this->firstPoleDrivers());
        $this->assertSame([$this->starter->id, $this->starter->id], $this->awards('early_bird')->pluck('driver_id')->all());
    }

    public function test_early_chick_follows_the_sprint_starting_grid(): void
    {
        [, $starter] = $this->qualifyingSession($this->round(), SessionType::SprintQualifying);

        $this->assertSame([$starter->id], $this->detect('early_chick', $starter->raceSession)->pluck('recipient.entryId')->all());
    }

    public function test_without_a_grid_the_listed_driver_takes_pole_over_qualifying_p1(): void
    {
        $round = $this->round(2021, 16, ['date' => '2021-10-10']);
        [$fastest, $starter] = $this->qualifyingSession($round, withGrid: false);
        $this->assertSame([$fastest->id], $this->detect('early_bird', $fastest->raceSession)->pluck('recipient.entryId')->all());

        config(['official_poles.rounds' => [['season' => 2021, 'round' => 16, 'driver' => 'max_verstappen']]]);

        $this->assertSame([$starter->id], $this->detect('early_bird', $fastest->raceSession)->pluck('recipient.entryId')->all());
    }
}
