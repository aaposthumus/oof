<?php

namespace Tests\Feature\Cast;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class UpcomingNumbersTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->travelTo('2027-01-10 12:00:00');
        config([
            'races.current_season' => 2027,
            'cast.numbers' => [2027 => ['norris' => 4]],
        ]);
    }

    public function test_the_set_number_replaces_last_seasons_number_while_the_upcoming_season_has_no_data(): void
    {
        $mclaren = $this->team(2026, 'mclaren');
        $this->racer('SoftLanding', $mclaren, 1, driver: ['jolpica_driver_id' => 'norris']);
        $this->racer('Plasteri', $mclaren, 81, driver: ['jolpica_driver_id' => 'piastri']);

        $response = $this->get('/cast')->assertOk();

        $response->assertSee('cast-plate__number">4<', false);
        $response->assertSee('cast-plate__number">81<', false);
        $response->assertDontSee('cast-plate__number">1<', false);
    }

    public function test_the_set_number_is_ignored_once_the_upcoming_season_has_its_own_data(): void
    {
        $racer = $this->racer('SoftLanding', $this->team(2026, 'mclaren'), 1, driver: ['jolpica_driver_id' => 'norris']);
        $this->seat($racer, $this->team(2027, 'mclaren'), 7);

        $response = $this->get('/cast')->assertOk();

        $response->assertSee('cast-plate__number">7<', false);
        $response->assertDontSee('cast-plate__number">4<', false);
    }
}
