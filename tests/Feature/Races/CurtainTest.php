<?php

namespace Tests\Feature\Races;

use App\Support\Races\FlagWaver;
use App\Support\Races\Weekend;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class CurtainTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
    }

    public function test_without_a_post_the_curtain_opens_two_hours_after_the_race_ends(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30');
        $weekend = new Weekend($round->fresh());

        $this->assertEquals(CarbonImmutable::parse('2027-05-30 18:00:00', 'UTC'), FlagWaver::revealsAt($weekend));
        $this->assertFalse(FlagWaver::isRevealed($weekend, CarbonImmutable::parse('2027-05-30 17:59:59', 'UTC')));
        $this->assertTrue(FlagWaver::isRevealed($weekend, CarbonImmutable::parse('2027-05-30 18:00:00', 'UTC')));
    }

    public function test_the_curtain_opens_when_the_flag_waver_post_is_published(): void
    {
        $round = $this->weekend(2027, 8, '2027-05-30', attributes: ['flag_waver_posted_at' => '2027-05-30 16:20:00']);
        $weekend = new Weekend($round->fresh());

        $this->assertEquals(CarbonImmutable::parse('2027-05-30 16:20:00', 'UTC'), FlagWaver::revealsAt($weekend));
        $this->assertTrue(FlagWaver::isRevealed($weekend, CarbonImmutable::parse('2027-05-30 16:20:00', 'UTC')));
    }

    public function test_closed_curtain_hides_the_flag_waver(): void
    {
        $this->weekend(2027, 8, '2027-05-30');
        $this->travelTo('2027-05-30 17:00:00');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<div class="curtain-stage" data-curtain>', false);
        $response->assertDontSee('curtain-stage__reveal', false);
        $response->assertSee('Revealed after the race.');
    }

    public function test_open_curtain_reveals_the_flag_waver(): void
    {
        $this->weekend(2027, 8, '2027-05-30', attributes: ['flag_waver_posted_at' => '2027-05-30 16:20:00']);
        $this->travelTo('2027-05-30 16:30:00');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<div class="curtain-stage is-open" data-curtain>', false);
        $response->assertSee('curtain-stage__reveal', false);
        $response->assertSee('Waved the chequered flag at the end of the race.');
    }

    public function test_archive_seasons_show_every_flag_waver(): void
    {
        $this->weekend(2025, 8, '2025-05-25');
        $this->travelTo('2027-03-01');

        $this->get('/races/2025/monaco')->assertOk()->assertSee('<div class="curtain-stage is-open" data-curtain>', false);
    }

    public function test_flag_waver_name_shows_when_configured(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        config(['races.flag_waver.names.'.$round->circuit->jolpica_circuit_id => 'Flappy']);

        $this->get('/races/2025/monaco')->assertOk()->assertSee('Flappy');
    }

    public function test_the_name_slot_shows_the_species_of_the_circuits_flag_waver(): void
    {
        $round = $this->weekend(2025, 8, '2025-05-25');
        $round->circuit->update(['jolpica_circuit_id' => 'monaco']);
        $this->travelTo('2027-03-01');

        $this->get('/races/2025/monaco')->assertOk()->assertSee('the octopus');
    }

    public function test_every_flag_waver_has_a_species_and_nothing_else(): void
    {
        $names = config('races.flag_waver.names');

        $this->assertCount(29, $names);
        $this->assertSame([], array_filter($names, fn (string $name): bool => ! str_starts_with($name, 'the ')));
        $this->assertSame('the Iberian lynx', $names['madring']);
        $this->assertSame('the groundhog and the moose', $names['villeneuve']);
    }
}
