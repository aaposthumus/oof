<?php

namespace Tests\Feature\Cast;

use App\Enums\DriverRole;
use App\Models\Season;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class CastSeasonPageTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
        config(['races.current_season' => 2027, 'cast.numbers' => []]);
    }

    public function test_a_season_shows_the_drivers_who_raced_in_it_and_have_a_nickname(): void
    {
        $haas = $this->team(2025, 'haas');
        $this->racer('Regular', $haas, 87);
        $this->racer('LeftEarly', $haas, 50, ['last_round_number' => 3]);
        $this->racer(null, $haas, 31);
        $this->racer('BenchWarmer', $haas, 99, ['role' => DriverRole::Reserve, 'first_round_number' => null, 'last_round_number' => null]);
        $this->racer('OnlyIn2026', $this->team(2026, 'haas'), 61);

        $this->get('/cast/2025')
            ->assertOk()
            ->assertSee('The cast · 2 drivers')
            ->assertSee('Regular')
            ->assertSee('LeftEarly')
            ->assertDontSee('No. 31')
            ->assertDontSee('BenchWarmer')
            ->assertDontSee('OnlyIn2026');
    }

    public function test_a_reserve_who_raced_is_shown_as_a_reserve(): void
    {
        $this->racer('Regular', $this->team(2025, 'haas'), 87);
        $this->racer('StandIn', $this->team(2025, 'haas'), 99, ['role' => DriverRole::Reserve, 'first_round_number' => 5, 'last_round_number' => 6]);

        $this->get('/cast/2025')->assertOk()->assertSee('The cast · 1 driver · 1 reserve')->assertSee('StandIn');
    }

    public function test_each_card_links_to_the_driver_page_of_that_season(): void
    {
        $this->racer('Outlawson', $this->team(2025, 'rb'), 30);

        $this->get('/cast/2025')
            ->assertOk()
            ->assertSee('href="'.url('/cast/outlawson/2025').'"', false)
            ->assertDontSee('href="'.url('/cast/outlawson/2026').'"', false);
    }

    public function test_the_numbers_are_that_seasons_numbers(): void
    {
        $driver = $this->racer('SoftLanding', $this->team(2025, 'mclaren'), 4);
        $this->seat($driver, $this->team(2026, 'mclaren'), 1);

        $this->get('/cast/2025')->assertOk()->assertSee('cast-plate__number">4<', false)->assertDontSee('cast-plate__number">1<', false);
        $this->get('/cast/2026')->assertOk()->assertSee('cast-plate__number">1<', false)->assertDontSee('cast-plate__number">4<', false);
    }

    public function test_the_numbers_set_for_the_upcoming_season_do_not_leak_into_a_past_season(): void
    {
        config(['cast.numbers' => [2027 => ['norris' => 4]]]);
        $this->racer('SoftLanding', $this->team(2026, 'mclaren'), 1, driver: ['jolpica_driver_id' => 'norris']);

        $this->get('/cast/2026')->assertOk()->assertSee('cast-plate__number">1<', false)->assertDontSee('cast-plate__number">4<', false);
        $this->get('/cast')->assertOk()->assertSee('cast-plate__number">4<', false);
    }

    public function test_the_order_is_the_one_of_the_cast_page(): void
    {
        $mclaren = $this->team(2025, 'mclaren');
        $ferrari = $this->team(2025, 'ferrari');
        $this->constructorsFinal(2024, [$this->teamOf(2024, $ferrari), $this->teamOf(2024, $mclaren)]);

        $this->racer('SoftLanding', $mclaren, 4);
        $this->racer('LeClutch', $ferrari, 16);
        $this->racer('Plasteri', $mclaren, 81);
        $this->racer('HammerOn', $ferrari, 44);

        $this->get('/cast/2025')->assertOk()->assertSeeInOrder(['LeClutch', 'HammerOn', 'SoftLanding', 'Plasteri']);
    }

    public function test_the_season_switcher_works_like_the_races_one(): void
    {
        $this->racer('Regular', $this->team(2025, 'haas'), 87);
        $this->team(2023, 'haas');
        $this->team(2024, 'haas');
        $this->team(2026, 'haas');

        $this->get('/cast/2025')
            ->assertOk()
            ->assertSee('aria-label="Previous season: 2024"', false)
            ->assertSee('href="'.url('/cast/2024').'"', false)
            ->assertSee('aria-label="Next season: 2026"', false)
            ->assertSee('href="'.url('/cast/2026').'"', false);

        $this->get('/cast/2023')->assertOk()->assertDontSee('Previous season', false);
        $this->get('/cast/2026')->assertOk()->assertSee('href="'.url('/cast').'"', false);
    }

    public function test_the_cast_page_is_the_upcoming_season_and_links_back_to_the_last_one(): void
    {
        $this->racer('Regular', $this->team(2026, 'haas'), 87);

        $this->get('/cast')
            ->assertOk()
            ->assertSee('<span class="season-switcher__year" aria-current="page">2027</span>', false)
            ->assertSee('href="'.url('/cast/2026').'"', false)
            ->assertDontSee('Next season', false);
    }

    public function test_the_upcoming_season_is_the_cast_page(): void
    {
        $this->get('/cast/2027')->assertRedirect(route('cast'));
    }

    public function test_seasons_outside_the_races_seasons_are_not_found(): void
    {
        $this->team(2022, 'haas');
        $this->team(2028, 'haas');

        $this->get('/cast/2022')->assertNotFound();
        $this->get('/cast/2028')->assertNotFound();
    }

    public function test_a_year_does_not_clash_with_a_nickname(): void
    {
        $this->racer('Outlawson', $this->team(2025, 'rb'), 30);

        $this->assertSame(url('/cast/2025'), route('cast.season', ['year' => 2025]));
        $this->get('/cast/2025')->assertOk()->assertSee('The cast · 1 driver');
        $this->get('/cast/outlawson')->assertOk()->assertSee('Motto of Outlawson');
        $this->get('/cast/outlawson/2025')->assertOk()->assertSee('Motto of Outlawson');
    }

    public function test_only_four_digits_make_a_year(): void
    {
        $this->racer('Outlawson', $this->team(2025, 'rb'), 30);

        $this->get('/cast/202')->assertNotFound();
        $this->get('/cast/20255')->assertNotFound();
        $this->get('/cast/2025x')->assertNotFound();
    }

    private function teamOf(int $year, SeasonTeam $current): SeasonTeam
    {
        return SeasonTeam::factory()->create([
            'season_id' => Season::query()->firstOrCreate(['year' => $year])->id,
            'team_id' => $current->team_id,
            'name' => $current->name,
        ]);
    }
}
