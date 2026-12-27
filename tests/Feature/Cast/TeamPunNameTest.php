<?php

namespace Tests\Feature\Cast;

use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class TeamPunNameTest extends TestCase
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

    public function test_each_season_shows_the_pun_name_of_that_seasons_team(): void
    {
        $driver = $this->racer('SoftLanding', $this->punTeam(2025, 'sauber', 'Swiss Roll'), 27);
        $this->seat($driver, $this->punTeam(2026, 'audi', 'Ring Binder'), 27);

        $this->get('/cast/2025')->assertOk()->assertSee('cast-pick__team">Swiss Roll<', false)->assertSee('cast-plate__team">Swiss Roll<', false)->assertDontSee('Ring Binder');
        $this->get('/cast/softlanding/2025')->assertOk()->assertSee('driver-hero__team">Swiss Roll<', false)->assertDontSee('Ring Binder');
        $this->get('/cast/softlanding/2026')->assertOk()->assertSee('driver-hero__team">Ring Binder<', false)->assertDontSee('Swiss Roll');
    }

    public function test_a_team_without_a_pun_name_shows_nothing(): void
    {
        $this->racer('SoftLanding', $this->punTeam(2025, 'sauber', null), 27);

        foreach (['/cast/2025', '/cast/softlanding/2025'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('cast-pick__team', false)
                ->assertDontSee('cast-plate__team', false)
                ->assertDontSee('driver-hero__team', false)
                ->assertDontSee('Real Sauber Team');
        }
    }

    public function test_the_cast_page_shows_no_team_while_last_seasons_line_up_stands_in(): void
    {
        $this->racer('SoftLanding', $this->punTeam(2026, 'audi', 'Ring Binder'), 27);

        $this->get('/cast')->assertOk()->assertSee('SoftLanding')->assertDontSee('Ring Binder');
    }

    public function test_the_cast_page_shows_the_team_in_the_preview_card_only(): void
    {
        $this->racer('SoftLanding', $this->punTeam(2027, 'audi', 'Ring Binder'), 27);

        $this->get('/cast')->assertOk()->assertSee('cast-plate__team">Ring Binder<', false)->assertDontSee('cast-pick__team', false);
    }

    private function punTeam(int $year, string $slug, ?string $punName): SeasonTeam
    {
        $team = $this->team($year, $slug);
        $team->update(['name' => 'Real '.ucfirst($slug).' Team', 'pun_name' => $punName]);

        return $team;
    }
}
