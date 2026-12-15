<?php

namespace Tests\Feature;

use App\Models\OpenF1SessionDriver;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Support\TeamColour;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TeamColourTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_muting_takes_a_little_saturation_and_adds_a_touch_of_lightness(): void
    {
        $this->assertSame('#de3a52', TeamColour::mute('#ED1131'));
        $this->assertSame('#16dbbd', TeamColour::mute('#00D7B6'));
        $this->assertSame('#9d9d9d', TeamColour::mute('#909090'));
    }

    public function test_a_colour_set_by_hand_takes_precedence_unmuted(): void
    {
        $team = SeasonTeam::factory()->create(['openf1_colour' => '#ED1131', 'colour_override' => '#DC0000']);

        $this->assertSame('#DC0000', $team->colour());
    }

    public function test_without_a_colour_set_by_hand_the_openf1_colour_is_muted(): void
    {
        $this->assertSame('#de3a52', SeasonTeam::factory()->create(['openf1_colour' => '#ED1131'])->colour());
        $this->assertNull(SeasonTeam::factory()->create()->colour());
    }

    public function test_openf1_colour_is_the_one_most_cars_carried(): void
    {
        $team = SeasonTeam::factory()->create();
        $round = Round::factory()->create(['season_id' => $team->season_id]);
        $this->car($team, $round, '2025-03-16', 'e80020');
        $this->car($team, $round, '2025-04-06', 'ED1131');
        $this->car($team, $round, '2025-05-18', 'ED1131');
        $this->car($team, $round, '2025-06-01', 'FF87BC');

        TeamColour::syncFromOpenF1();

        $this->assertSame('#ED1131', $team->refresh()->openf1_colour);
    }

    public function test_on_a_tie_the_latest_colour_wins(): void
    {
        $team = SeasonTeam::factory()->create();
        $round = Round::factory()->create(['season_id' => $team->season_id]);
        $this->car($team, $round, '2025-03-16', '3671C6');
        $this->car($team, $round, '2025-09-07', '4781D7');

        TeamColour::syncFromOpenF1();

        $this->assertSame('#4781D7', $team->refresh()->openf1_colour);
    }

    public function test_sync_touches_only_the_given_teams(): void
    {
        $synced = SeasonTeam::factory()->create();
        $other = SeasonTeam::factory()->create();
        $this->car($synced, Round::factory()->create(['season_id' => $synced->season_id]), '2025-03-16', '229971');
        $this->car($other, Round::factory()->create(['season_id' => $other->season_id]), '2025-03-16', 'FF8000');

        TeamColour::syncFromOpenF1([$synced->id]);

        $this->assertSame('#229971', $synced->refresh()->openf1_colour);
        $this->assertNull($other->refresh()->openf1_colour);
    }

    private function car(SeasonTeam $team, Round $round, string $date, string $colour): void
    {
        OpenF1SessionDriver::factory()->create([
            'race_session_id' => RaceSession::factory()->create(['round_id' => Round::factory()->create(['season_id' => $round->season_id])->id, 'scheduled_date' => $date])->id,
            'season_team_id' => $team->id,
            'team_colour' => $colour,
        ]);
    }
}
