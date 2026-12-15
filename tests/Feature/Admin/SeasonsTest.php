<?php

namespace Tests\Feature\Admin;

use App\Enums\AwardScope;
use App\Enums\AwardSource;
use App\Enums\AwardStatus;
use App\Enums\RecipientType;
use App\Filament\Resources\OofscoreStandings\OofscoreStandingResource;
use App\Filament\Resources\OofscoreStandings\Pages\ListOofscoreStandings;
use App\Filament\Resources\Seasons\Pages\ListSeasons;
use App\Filament\Resources\Seasons\Pages\ViewSeason;
use App\Filament\Resources\Seasons\RelationManagers\TeamsRelationManager;
use App\Filament\Resources\Seasons\SeasonResource;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\OofscoreStanding;
use App\Models\Season;
use App\Models\SeasonTeam;
use App\Models\User;
use App\Support\TeamColour;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

class SeasonsTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        $this->catalogue();
    }

    public function test_lists_seasons_newest_first_with_rounds_status_champion_and_award_count(): void
    {
        $older = $this->round(2024, 1)->season;
        $this->round(2024, 2);
        $older->update(['oofscore_closed_at' => now()]);
        $newer = $this->round(2025, 1)->season;
        $champion = Driver::factory()->create(['given_name' => 'Ada', 'family_name' => 'Apex']);
        $this->seasonAward($older, 'oofscore_champion', ['driver_id' => $champion->id, 'detail' => '100 points']);
        $this->seasonAward($older, 'homebody', ['driver_id' => $champion->id, 'status' => AwardStatus::Suppressed]);

        Livewire::test(ListSeasons::class)
            ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
            ->assertTableColumnStateSet('rounds_count', 2, $older)
            ->assertTableColumnStateSet('status', 'Closed', $older)
            ->assertTableColumnStateSet('status', 'Open', $newer)
            ->assertTableColumnStateSet('champion', ['Ada Apex'], $older)
            ->assertTableColumnStateSet('season_awards_count', 1, $older)
            ->assertTableColumnStateSet('season_awards_count', 0, $newer);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function years(): array
    {
        return ['2026' => [2026], '2025' => [2025], '1950' => [1950]];
    }

    #[DataProvider('years')]
    public function test_a_season_page_renders_with_its_winners(int $year): void
    {
        $season = $this->round($year, 1)->season;
        $driver = Driver::factory()->create(['given_name' => 'Ada', 'family_name' => 'Apex']);
        $this->seasonAward($season, 'creature_of_habit', ['driver_id' => $driver->id, 'detail' => '10 wins']);

        $this->get(SeasonResource::getUrl('view', ['record' => $season]))
            ->assertOk()
            ->assertSeeInOrder(['Season awards', 'Creature of Habit', 'Ada Apex', '10 wins', 'Most Collected']);
    }

    public function test_a_team_award_shows_the_team_and_an_unwon_award_says_no_winner(): void
    {
        $season = $this->round(2025, 1)->season;
        $team = SeasonTeam::factory()->create(['season_id' => $season->id, 'name' => 'Paper Racing']);
        $this->seasonAward($season, 'fastest_food', ['season_team_id' => $team->id, 'detail' => '2.0 s']);

        Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->assertSeeInOrder(['Fastest Food', 'Paper Racing', '2.0 s'])
            ->assertSeeInOrder(['Like a Metronome', 'No winner']);
    }

    public function test_fastest_food_is_awarded_changed_and_removed_by_hand(): void
    {
        $season = $this->round(2025, 1)->season;
        [$red, $blue] = SeasonTeam::factory()->count(2)->create(['season_id' => $season->id]);
        $page = Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->assertActionHidden('editFastestFood')
            ->assertActionHidden('removeFastestFood');

        $page->callAction('awardFastestFood', ['season_team_id' => $red->id, 'detail' => '1.91 s · Lawson, Qatar GP'])
            ->assertHasNoActionErrors()
            ->assertSee('1.91 s · Lawson, Qatar GP')
            ->assertActionHidden('awardFastestFood');

        $award = AchievementAward::query()->sole();
        $this->assertSame(
            ['fastest_food', AwardScope::Season, "season:{$season->id}", RecipientType::Team, $red->id, $red->team_id, AwardStatus::Final, AwardSource::Manual],
            [$award->achievement->key, $award->scope, $award->context_key, $award->recipient_type, $award->season_team_id, $award->team_id, $award->status, $award->source],
        );

        $page->callAction('editFastestFood', ['season_team_id' => $blue->id, 'detail' => '1.89 s'])->assertHasNoActionErrors();

        $award->refresh();
        $this->assertSame([$blue->id, $blue->team_id, '1.89 s', AwardStatus::Final], [$award->season_team_id, $award->team_id, $award->detail, $award->status]);

        $page->callAction('removeFastestFood')->assertActionVisible('awardFastestFood');

        $this->assertSame(0, AchievementAward::query()->count());
    }

    public function test_fastest_food_takes_only_a_team_of_the_season_and_a_detail(): void
    {
        $season = $this->round(2025, 1)->season;
        $otherTeam = SeasonTeam::factory()->create(['season_id' => $this->round(2024, 1)->season_id]);

        Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->callAction('awardFastestFood', ['season_team_id' => $otherTeam->id, 'detail' => null])
            ->assertHasActionErrors(['season_team_id', 'detail']);

        $this->assertSame(0, AchievementAward::query()->count());
    }

    public function test_a_season_without_awards_lists_every_season_achievement_as_not_decided(): void
    {
        $season = $this->round(2025, 1)->season;

        $page = Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->assertSee('No OOFscore Champion')
            ->assertSee('Season awards not decided yet')
            ->assertSee('No Most Collected awards in this season.');

        foreach (Achievement::query()->where('scope', AwardScope::Season)->pluck('name') as $name) {
            $page->assertSee($name);
        }
    }

    public function test_a_season_before_the_oofscore_names_why_an_award_has_no_winner(): void
    {
        $season = $this->round(1950, 1)->season;

        Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->assertSee('No OOFscore for this season')
            ->assertSeeInOrder(['Homebody', 'Counts from 2023'])
            ->assertSeeInOrder(['Fastest Food', 'Awarded by hand'])
            ->assertSeeInOrder(['Slow Food', 'Counts from 2023']);
    }

    public function test_shows_the_champion_most_collected_and_a_link_to_the_final_standings(): void
    {
        $this->round(2025, 1);
        $last = $this->round(2025, 2);
        $season = $last->season;
        $driver = Driver::factory()->create(['given_name' => 'Ada', 'family_name' => 'Apex']);
        $other = Driver::factory()->create(['given_name' => 'Bo', 'family_name' => 'Brake']);
        OofscoreStanding::factory()->create(['season_id' => $season->id, 'round_id' => $last->id, 'driver_id' => $driver->id, 'position' => 1]);
        $this->seasonAward($season, 'oofscore_champion', ['driver_id' => $driver->id, 'detail' => '985 points']);

        foreach ([$driver, $other] as $holder) {
            $this->seasonAward($season, 'most_collected', ['driver_id' => $holder->id, 'instance_key' => "e{$holder->id}:lapped_dog", 'detail' => 'Lapped Dog ×11']);
        }

        Livewire::test(ViewSeason::class, ['record' => $season->id])
            ->assertSee('Ada Apex · 985 points')
            ->assertSeeInOrder(['Most Collected', 'Lapped Dog', 'Ada Apex', 'Bo Brake', '11'])
            ->assertSeeHtml(e(OofscoreStandingResource::getUrl('index', ['filters' => ['round_id' => ['value' => $last->id]]])));
    }

    public function test_the_standings_link_filters_on_the_given_round(): void
    {
        $earlier = OofscoreStanding::factory()->create(['season_id' => $this->round(2024, 1)->season_id, 'round_id' => $this->round(2024, 2)->id]);
        $later = OofscoreStanding::factory()->create(['season_id' => $this->round(2025, 1)->season_id, 'round_id' => $this->round(2025, 2)->id]);

        Livewire::withQueryParams(['filters' => ['round_id' => ['value' => $earlier->round_id]]])
            ->test(ListOofscoreStandings::class)
            ->assertCanSeeTableRecords([$earlier])
            ->assertCanNotSeeTableRecords([$later]);
    }

    public function test_season_page_lists_team_colours_and_sets_one_by_hand(): void
    {
        $season = $this->round(2026, 1)->season;
        $ferrari = SeasonTeam::factory()->for($season)->create(['name' => 'Ferrari', 'openf1_colour' => '#ED1131']);
        $mclaren = SeasonTeam::factory()->for($season)->create(['name' => 'McLaren', 'openf1_colour' => '#F47600', 'colour_override' => '#FF8000', 'secondary_colour_override' => '#1A1A1A']);
        $elsewhere = SeasonTeam::factory()->create(['name' => 'Elsewhere']);

        Livewire::test(TeamsRelationManager::class, ['ownerRecord' => $season, 'pageClass' => ViewSeason::class])
            ->assertCanSeeTableRecords([$ferrari, $mclaren], inOrder: true)
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->callTableAction('edit', $ferrari, ['colour_override' => '#dc0000', 'secondary_colour_override' => '#ffd100'])
            ->assertHasNoTableActionErrors()
            ->callTableAction('edit', $mclaren, ['colour_override' => null, 'secondary_colour_override' => '#1A1A1A'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('#DC0000', $ferrari->refresh()->colour_override);
        $this->assertSame('#FFD100', $ferrari->secondary_colour_override);
        $this->assertNull($mclaren->refresh()->colour_override);
        $this->assertSame('#DC0000', $ferrari->colour());
    }

    public function test_teams_table_shows_the_colour_the_site_uses_and_why(): void
    {
        $season = $this->round(2026, 1)->season;
        $ferrari = SeasonTeam::factory()->for($season)->create(['name' => 'Ferrari', 'colour_override' => '#DC0000', 'secondary_colour_override' => '#FFD100']);
        $haas = SeasonTeam::factory()->for($season)->create(['name' => 'Haas', 'colour_override' => '#F7F0EC', 'secondary_colour_override' => '#D7263D']);
        $mclaren = SeasonTeam::factory()->for($season)->create(['name' => 'McLaren', 'colour_override' => '#FF8000', 'secondary_colour_override' => '#1A1A1A']);
        $mercedes = SeasonTeam::factory()->for($season)->create(['name' => 'Mercedes', 'openf1_colour' => '#00D7B6']);
        $papaya = TeamColour::darkenTo('#FF8000', 3.0);

        Livewire::test(TeamsRelationManager::class, ['ownerRecord' => $season, 'pageClass' => ViewSeason::class])
            ->assertTableColumnStateSet('used', '#DC0000', $ferrari)
            ->assertTableColumnStateSet('rule', 'Team colour 4.6:1', $ferrari)
            ->assertTableColumnStateSet('used', '#D7263D', $haas)
            ->assertTableColumnStateSet('rule', 'Near-white (1.0:1): second colour', $haas)
            ->assertTableColumnStateSet('used', $papaya, $mclaren)
            ->assertTableColumnStateSet('rule', 'Darkened to 3:1 (team colour 2.2:1)', $mclaren)
            ->assertTableColumnStateSet('used', '#109d88', $mercedes)
            ->assertTableColumnStateSet('rule', 'Darkened to 3:1 (team colour 1.6:1)', $mercedes)
            ->assertTableColumnStateSet('team_colour', '#16dbbd', $mercedes);
    }

    public function test_a_colour_set_by_hand_must_be_a_hex_colour(): void
    {
        $season = $this->round(2026, 1)->season;
        $team = SeasonTeam::factory()->for($season)->create(['name' => 'Ferrari']);

        Livewire::test(TeamsRelationManager::class, ['ownerRecord' => $season, 'pageClass' => ViewSeason::class])
            ->callTableAction('edit', $team, ['colour_override' => 'red'])
            ->assertHasTableActionErrors(['colour_override']);
    }

    public function test_the_dropdown_goes_to_another_season(): void
    {
        $older = $this->round(2024, 1)->season;
        $newer = $this->round(2025, 1)->season;

        Livewire::test(ViewSeason::class, ['record' => $newer->id])
            ->assertSet('jumpToSeason', $newer->id)
            ->set('jumpToSeason', $older->id)
            ->assertRedirect(SeasonResource::getUrl('view', ['record' => $older]));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function seasonAward(Season $season, string $key, array $attributes = []): AchievementAward
    {
        return AchievementAward::factory()->create([
            'scope' => AwardScope::Season,
            'race_session_id' => null,
            'season_id' => $season->id,
            'achievement_id' => Achievement::query()->where('key', $key)->firstOrFail()->id,
            ...$attributes,
        ]);
    }
}
