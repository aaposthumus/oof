<?php

namespace Tests\Feature\Migrations;

use App\Models\Season;
use App\Models\SeasonTeam;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SetTeamColoursTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_15_210028_set_team_colours.php');
    }

    public function test_sets_the_2026_draft_car_colours_and_keeps_one_set_in_the_cms(): void
    {
        $season = Season::factory()->create(['year' => 2026]);
        $mercedes = SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => 'mercedes']);
        $cadillac = SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => 'cadillac']);
        $edited = SeasonTeam::factory()->for($season)->create(['jolpica_constructor_id' => 'ferrari', 'colour_override' => '#AA0000']);
        $earlier = SeasonTeam::factory()->for(Season::factory()->create(['year' => 2025]))->create(['jolpica_constructor_id' => 'mercedes']);

        $this->migration()->up();

        $this->assertSame('#00A19C', $mercedes->refresh()->colour_override);
        $this->assertSame('#0E0E0E', $cadillac->refresh()->colour_override);
        $this->assertSame('#AA0000', $edited->refresh()->colour_override);
        $this->assertNull($earlier->refresh()->colour_override);

        $this->migration()->down();

        $this->assertNull($mercedes->refresh()->colour_override);
        $this->assertSame('#AA0000', $edited->refresh()->colour_override);
    }
}
