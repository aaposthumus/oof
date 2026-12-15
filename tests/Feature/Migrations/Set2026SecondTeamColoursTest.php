<?php

namespace Tests\Feature\Migrations;

use App\Models\Season;
use App\Models\SeasonTeam;
use App\Support\TeamColour;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class Set2026SecondTeamColoursTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_15_212218_set_2026_second_team_colours.php');
    }

    public function test_sets_the_2026_suit_colours_and_keeps_one_set_in_the_cms(): void
    {
        $season = Season::factory()->create(['year' => 2026]);
        $racingBulls = SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => 'rb']);
        $edited = SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => 'haas', 'secondary_colour_override' => '#AA0000']);
        $earlier = SeasonTeam::factory()->for(Season::factory()->create(['year' => 2025]))->create(['jolpica_constructor_id' => 'rb']);

        $this->migration()->up();

        $this->assertSame('#1E5BC6', $racingBulls->refresh()->secondary_colour_override);
        $this->assertSame('#AA0000', $edited->refresh()->secondary_colour_override);
        $this->assertNull($earlier->refresh()->secondary_colour_override);

        $this->migration()->down();

        $this->assertNull($racingBulls->refresh()->secondary_colour_override);
        $this->assertSame('#AA0000', $edited->refresh()->secondary_colour_override);
    }

    public function test_2026_mclaren_and_audi_keep_their_own_colour_and_the_white_cars_use_their_second(): void
    {
        $season = Season::factory()->create(['year' => 2026]);
        $teams = collect(['mclaren', 'audi', 'rb', 'haas', 'ferrari'])
            ->mapWithKeys(fn (string $constructor): array => [$constructor => SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => $constructor])]);

        (require database_path('migrations/2026_12_15_210028_set_team_colours.php'))->up();
        $this->migration()->up();
        $page = $teams->map(fn (SeasonTeam $team): array => $team->refresh()->pageColour());

        $this->assertSame([TeamColour::RULE_DARKENED, TeamColour::darkenTo('#FF8000', 3.0)], [$page['mclaren']['rule'], $page['mclaren']['colour']]);
        $this->assertSame([TeamColour::RULE_DARKENED, TeamColour::darkenTo('#8A9199', 3.0)], [$page['audi']['rule'], $page['audi']['colour']]);
        $this->assertSame([TeamColour::RULE_SECOND, '#1E5BC6'], [$page['rb']['rule'], $page['rb']['colour']]);
        $this->assertSame([TeamColour::RULE_SECOND, '#D7263D'], [$page['haas']['rule'], $page['haas']['colour']]);
        $this->assertSame([TeamColour::RULE_TEAM, '#DC0000'], [$page['ferrari']['rule'], $page['ferrari']['colour']]);
    }
}
