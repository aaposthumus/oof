<?php

namespace Tests\Feature\Races;

use App\Models\Circuit;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Support\Races\Artwork;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * A real team name never appears in an art file name, so never in an image
 * address either.
 */
class ArtFileNamesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_circuit_named_after_a_team_has_its_art_under_another_name(): void
    {
        $round = Round::factory()->for(Circuit::factory()->state(['jolpica_circuit_id' => 'red_bull_ring']))->create();

        foreach ([Artwork::backdrop($round), Artwork::diorama($round), Artwork::flagWaver($round), Artwork::flagWaverShadow($round), Artwork::flagWaverOf('red_bull_ring')] as $image) {
            $this->assertSame('bull-run-ring', $image->name);
        }
    }

    public function test_a_team_headshot_is_named_by_the_pun_name(): void
    {
        $seasonTeam = SeasonTeam::factory()->create(['name' => 'Alpine F1 Team', 'pun_name' => 'Alp & Away']);

        $this->assertSame('headshots/team--alp-away.png', Artwork::teamHeadshot($seasonTeam)->relativePath());
    }

    public function test_a_team_without_a_pun_name_has_a_nameless_headshot(): void
    {
        $seasonTeam = SeasonTeam::factory()->create(['name' => 'Ferrari', 'pun_name' => null, 'jolpica_constructor_id' => 'ferrari']);

        $this->assertSame('headshots/team--unknown.png', Artwork::teamHeadshot($seasonTeam)->relativePath());
        $this->assertSame('headshots/team--unknown.png', Artwork::teamHeadshot(null)->relativePath());
    }
}
