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

    public function test_contrast_is_measured_against_the_cream_page(): void
    {
        $this->assertEqualsWithDelta(1.0, TeamColour::contrast('#F6F1E6'), 0.001);
        $this->assertEqualsWithDelta(1.01, TeamColour::contrast('#EDF1F8'), 0.01);
        $this->assertEqualsWithDelta(16.76, TeamColour::contrast('#111111'), 0.01);
    }

    public function test_a_team_colour_with_three_to_one_contrast_is_used_as_it_is(): void
    {
        $this->assertSame(
            ['colour' => '#DC0000', 'rule' => TeamColour::RULE_TEAM],
            array_intersect_key(TeamColour::forPage('#DC0000', '#FFD100'), ['colour' => 0, 'rule' => 0]),
        );
    }

    public function test_a_light_team_colour_gives_way_to_the_second_colour(): void
    {
        $page = TeamColour::forPage('#EDF1F8', '#1E5BC6');

        $this->assertSame('#1E5BC6', $page['colour']);
        $this->assertSame(TeamColour::RULE_SECOND, $page['rule']);
    }

    public function test_without_a_second_colour_the_team_colour_is_darkened_just_enough(): void
    {
        $page = TeamColour::forPage('#88D1C3');

        $this->assertSame(TeamColour::RULE_DARKENED, $page['rule']);
        $this->assertGreaterThanOrEqual(3.0, $page['contrast']);
        $this->assertLessThan(3.05, $page['contrast']);
        $this->assertEqualsWithDelta(3.0, TeamColour::contrast($page['colour']), 0.05);
    }

    public function test_a_team_colour_that_is_not_near_white_is_darkened_rather_than_swapped(): void
    {
        $mclaren = TeamColour::forPage('#FF8000', '#1A1A1A');
        $audi = TeamColour::forPage('#8A9199', '#111111');

        $this->assertSame(TeamColour::RULE_DARKENED, $mclaren['rule']);
        $this->assertSame(TeamColour::darkenTo('#FF8000', 3.0), $mclaren['colour']);
        $this->assertSame(TeamColour::RULE_DARKENED, $audi['rule']);
        $this->assertSame(TeamColour::darkenTo('#8A9199', 3.0), $audi['colour']);
        $this->assertLessThan(3.05, $audi['contrast']);
    }

    public function test_a_near_white_team_colour_with_a_too_light_second_colour_darkens_the_second(): void
    {
        $page = TeamColour::forPage('#EDF1F8', '#C0C5CA');

        $this->assertSame(TeamColour::RULE_SECOND_DARKENED, $page['rule']);
        $this->assertSame(TeamColour::darkenTo('#C0C5CA', 3.0), $page['colour']);
        $this->assertGreaterThanOrEqual(3.0, $page['contrast']);
        $this->assertLessThan(3.05, $page['contrast']);
    }

    public function test_a_near_white_team_colour_without_a_second_colour_is_darkened(): void
    {
        $page = TeamColour::forPage('#F7F0EC');

        $this->assertSame(TeamColour::RULE_DARKENED, $page['rule']);
        $this->assertGreaterThanOrEqual(3.0, $page['contrast']);
    }

    public function test_near_white_means_under_one_and_a_half_to_one(): void
    {
        $this->assertLessThan(TeamColour::NEAR_WHITE_CONTRAST, TeamColour::contrast('#EDF1F8'));
        $this->assertLessThan(TeamColour::NEAR_WHITE_CONTRAST, TeamColour::contrast('#F7F0EC'));
        $this->assertGreaterThan(TeamColour::NEAR_WHITE_CONTRAST, TeamColour::contrast('#FF8000'));
        $this->assertGreaterThan(TeamColour::NEAR_WHITE_CONTRAST, TeamColour::contrast('#8A9199'));
    }

    public function test_darkening_keeps_the_hue(): void
    {
        $darkened = TeamColour::darkenTo('#FF8000', 3.0);

        [$red, $green, $blue] = array_map('hexdec', str_split(ltrim($darkened, '#'), 2));
        $this->assertGreaterThan($green, $red);
        $this->assertSame(0, $blue);
        $this->assertGreaterThanOrEqual(3.0, TeamColour::contrast($darkened));
    }

    public function test_season_team_page_colour_uses_its_second_colour_set_by_hand(): void
    {
        $team = SeasonTeam::factory()->create(['colour_override' => '#F7F0EC', 'secondary_colour_override' => '#D7263D']);

        $this->assertSame(['colour' => '#D7263D', 'rule' => TeamColour::RULE_SECOND], array_intersect_key($team->pageColour(), ['colour' => 0, 'rule' => 0]));
        $this->assertSame('#F7F0EC', $team->colour());
        $this->assertNull(SeasonTeam::factory()->create()->pageColour());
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
