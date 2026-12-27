<?php

namespace Tests\Feature\Races;

use App\Models\SeasonTeam;
use App\Support\Races\Artwork;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Team headshots are named by pun name: a real team name never appears in
 * their file name or image address.
 */
class ArtFileNamesTest extends TestCase
{
    use LazilyRefreshDatabase;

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
