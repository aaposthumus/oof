<?php

namespace Tests\Feature\Cast;

use App\Enums\DriverRole;
use App\Models\Character;
use App\Models\DriverStanding;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class CastPageTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
    }

    public function test_teams_follow_last_seasons_constructors_with_teammates_together_and_the_reserve_after_them(): void
    {
        $mclaren = $this->team(2027, 'mclaren');
        $ferrari = $this->team(2027, 'ferrari');
        $this->constructorsFinal(2026, [$this->teamOf(2026, $ferrari), $this->teamOf(2026, $mclaren)]);

        $this->racer('SoftLanding', $mclaren, 1);
        $this->racer('LeClutch', $ferrari, 16);
        $this->racer('Plasteri', $mclaren, 81);
        $this->racer('HammerOn', $ferrari, 44);
        $this->racer('BenchWarmer', $ferrari, 99, ['role' => DriverRole::Reserve]);

        $response = $this->get('/cast')->assertOk();

        $response->assertSeeInOrder(['LeClutch', 'HammerOn', 'BenchWarmer', 'SoftLanding', 'Plasteri']);
        $this->assertSame(1, substr_count($response->getContent(), 'cast-pick--reserve'));
        $response->assertSee('The cast · 4 drivers · 1 reserve');
    }

    public function test_the_text_comes_from_config_and_only_this_seasons_drivers_show(): void
    {
        $this->racer('SoftLanding', $this->team(2027, 'mclaren'), 1);
        $this->racer('Retiree', $this->team(2026, 'haas'), 31);
        $this->racer('StandIn', $this->team(2027, 'haas'), 50, ['last_round_number' => 3]);
        $this->racer('Regular', $this->team(2027, 'haas'), 87, ['first_round_number' => 1, 'last_round_number' => 10]);

        $this->get('/cast')
            ->assertOk()
            ->assertSee('Meet the cardboard cast')
            ->assertSee('Every driver on the grid, in a homemade car of his own.')
            ->assertSee('The cast · 2 drivers')
            ->assertSee('SoftLanding')
            ->assertSee('Regular')
            ->assertDontSee('Retiree')
            ->assertDontSee('StandIn');
    }

    public function test_during_the_reveal_days_the_most_recently_revealed_driver_is_selected(): void
    {
        $team = $this->team(2027, 'mclaren');
        $this->racer('EarlyBird', $team, 1, driver: ['reveal_at' => '2027-01-05 18:00:00']);
        $this->racer('JustNow', $team, 81, driver: ['reveal_at' => '2027-01-09 18:00:00']);
        $this->racer('NotYet', $this->team(2027, 'ferrari'), 16, driver: ['reveal_at' => '2027-01-20 18:00:00']);

        $this->assertSelected($this->get('/cast'), 'JustNow');
    }

    public function test_before_round_1_the_reigning_champion_is_selected(): void
    {
        $team = $this->team(2027, 'mclaren');
        $this->racer('Plasteri', $team, 81);
        $champion = $this->racer('SoftLanding', $team, 1);
        $final = Round::factory()->for(Season::query()->firstOrCreate(['year' => 2026]))->create(['round_number' => 24]);
        DriverStanding::query()->create(['round_id' => $final->id, 'driver_id' => $champion->id, 'position' => 1, 'position_text' => '1', 'points' => 400, 'wins' => 8]);

        $this->assertSelected($this->get('/cast'), 'SoftLanding');
    }

    public function test_once_the_season_runs_the_oofscore_leader_is_selected(): void
    {
        $team = $this->team(2027, 'mclaren');
        $this->racer('SoftLanding', $team, 1);
        $leader = $this->racer('Plasteri', $team, 81);
        $round = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Australia');
        $this->oofscores($round, [$leader->id => 40]);
        $this->travelTo('2027-03-10 12:00:00');

        $this->assertSelected($this->get('/cast'), 'Plasteri');
    }

    public function test_also_starring_shows_the_presenters_until_the_pipeline_records_appearances(): void
    {
        $this->get('/cast')
            ->assertOk()
            ->assertSee('Rufus Oofley')
            ->assertSee('Nora Stampfield')
            ->assertDontSee('Safety Car')
            ->assertDontSee('Soft tyre')
            ->assertDontSee('Box Box');

        Character::query()->where('key', 'box-box')->update(['first_appeared_at' => '2027-01-09 12:00:00']);
        Character::query()->where('key', 'hairpin')->update(['first_appeared_at' => '2027-02-01 12:00:00']);

        $this->get('/cast')->assertSee('Box Box')->assertDontSee('Hairpin');
    }

    public function test_a_bio_shows_only_once_approved(): void
    {
        Character::query()->where('key', 'rufus-oofley')->update(['bio' => 'Draft bio of Rufus.', 'bio_approved' => false]);
        Character::query()->where('key', 'nora-stampfield')->update(['bio' => 'Approved bio of Nora.', 'bio_approved' => true]);

        $this->get('/cast')
            ->assertSee('Approved bio of Nora.')
            ->assertDontSee('Draft bio of Rufus.');
    }

    public function test_the_supporting_cast_is_seeded_from_the_list_with_empty_bios(): void
    {
        $this->assertSame(23, Character::query()->count());
        $this->assertSame(0, Character::query()->whereNotNull('bio')->count());
        $this->assertSame(
            ['Rufus Oofley', 'Nora Stampfield', 'The Safety Car', 'Soft tyre', 'Medium tyre', 'Hard tyre', 'Intermediate tyre', 'Wet tyre'],
            Character::query()->orderBy('sort')->limit(8)->pluck('name')->all(),
        );
    }

    private function teamOf(int $year, SeasonTeam $current): SeasonTeam
    {
        return SeasonTeam::factory()->create([
            'season_id' => Season::query()->firstOrCreate(['year' => $year])->id,
            'team_id' => $current->team_id,
            'name' => $current->name,
        ]);
    }

    private function assertSelected(TestResponse $response, string $nickname): void
    {
        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/data-cast-selected-body>\s*<figure[^>]*>.*?<figcaption data-nickname title="'.$nickname.'" class="cast-plate__name">'.$nickname.'</s',
            $response->getContent(),
        );
    }
}
