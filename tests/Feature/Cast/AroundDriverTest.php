<?php

namespace Tests\Feature\Cast;

use App\Enums\DriverRole;
use App\Models\Driver;
use App\Models\Season;
use App\Support\Cast\AroundDriver;
use App\Support\Cast\SeasonLineup;
use App\Support\Cast\SeasonStandings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class AroundDriverTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    /** @var array<string, Driver> */
    private array $drivers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();

        foreach (['alpha' => ['A1' => 1, 'A2' => 2], 'bravo' => ['B1' => 3, 'B2' => 4], 'charlie' => ['C1' => 5, 'C2' => 6]] as $team => $seats) {
            foreach ($seats as $nickname => $number) {
                $this->drivers[$nickname] = $this->racer($nickname, $this->team(2027, $team), $number);
            }
        }
    }

    /**
     * Standings: A1, B1, A2, C1, C2, B2.
     */
    private function afterRoundOne(): void
    {
        $round = $this->weekend(2027, 1, '2027-03-07');
        $this->oofscores($round, collect(['A1', 'B1', 'A2', 'C1', 'C2', 'B2'])->mapWithKeys(fn (string $nickname, int $index): array => [$this->drivers[$nickname]->id => 100 - $index])->all());
    }

    public function test_the_teammate_and_the_drivers_directly_above_and_below(): void
    {
        $this->afterRoundOne();

        $this->assertSame([['A1', 'teammate'], ['B1', 'ahead'], ['C1', 'behind']], $this->around('A2'));
    }

    public function test_the_leader_gets_the_two_below(): void
    {
        $this->afterRoundOne();

        $this->assertSame([['A2', 'teammate'], ['B1', 'behind'], ['C1', 'behind']], $this->around('A1'));
    }

    public function test_the_last_driver_gets_the_two_above(): void
    {
        $this->afterRoundOne();

        $this->assertSame([['B1', 'teammate'], ['C1', 'ahead'], ['C2', 'ahead']], $this->around('B2'));
    }

    public function test_a_teammate_who_is_also_a_neighbour_makes_way_for_the_next_driver_in_that_direction(): void
    {
        $this->afterRoundOne();

        $this->assertSame([['C2', 'teammate'], ['A2', 'ahead'], ['B2', 'behind']], $this->around('C1'));
    }

    public function test_before_round_1_the_drivers_before_and_after_in_roster_order(): void
    {
        $this->assertSame([['B2', 'teammate'], ['A2', 'grid'], ['C1', 'grid']], $this->around('B1'));
    }

    public function test_a_reserve_gets_both_regular_teammates_first(): void
    {
        $this->drivers['R'] = $this->racer('R', $this->team(2027, 'alpha'), 99, ['role' => DriverRole::Reserve]);

        $around = $this->around('R');

        $this->assertSame([['A1', 'teammate'], ['A2', 'teammate']], array_slice($around, 0, 2));
        $this->assertCount(3, $around);
    }

    public function test_the_driver_page_shows_the_three_cards(): void
    {
        $this->afterRoundOne();
        $this->travelTo('2027-03-10 12:00:00');

        $this->get('/cast/a2')
            ->assertOk()
            ->assertSeeText('Around A2')
            ->assertSee('Teammate · P1')
            ->assertSee('P2 · Right ahead')
            ->assertSee('P4 · Right behind');
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function around(string $nickname): array
    {
        $season = Season::query()->where('year', 2027)->firstOrFail();
        $lineup = SeasonLineup::for($season);

        return AroundDriver::for($lineup->find($this->drivers[$nickname]->id), $lineup, SeasonStandings::for($season))
            ->map(fn (array $card): array => [$card['entry']->driver->currentNickname()->nickname, $card['relation']])
            ->all();
    }
}
