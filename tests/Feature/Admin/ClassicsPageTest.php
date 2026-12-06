<?php

namespace Tests\Feature\Admin;

use App\Enums\AchievementTier;
use App\Enums\ClassicStatus;
use App\Enums\MomentCandidateStatus;
use App\Enums\SessionType;
use App\Filament\Resources\ClassicRaces\Pages\ListClassicRaces;
use App\Filament\Resources\ClassicRaces\Pages\ViewClassicRace;
use App\Filament\Resources\ClassicRaces\RelationManagers\AwardsRelationManager;
use App\Filament\Resources\ClassicRaces\RelationManagers\CandidatesRelationManager;
use App\Filament\Resources\Rounds\Pages\ViewRound;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\ClassicRace;
use App\Models\Driver;
use App\Models\MomentCandidate;
use App\Models\MomentSensitivity;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\Season;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ClassicsPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-06 12:00');
        config(['admin.emails' => ['admin@example.com']]);

        $this->admin = User::factory()->create(['email' => 'admin@example.com']);
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('nimda');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function classic(int $year, string $name = 'British Grand Prix', array $attributes = []): ClassicRace
    {
        $round = Round::factory()->for(Season::firstOrCreate(['year' => $year]))->create(['name' => $name, 'date' => "{$year}-07-10"]);

        return ClassicRace::factory()->for($round)->create($attributes);
    }

    public function test_the_page_is_reachable_in_the_admin_panel(): void
    {
        $this->classic(1976, 'Japanese Grand Prix');

        $this->get('/_nimda/classics')->assertOk()->assertSee('OOF Classics')->assertSee('Japanese Grand Prix');
    }

    public function test_it_ranks_eligible_races_by_score_and_leaves_out_excluded_sensitive_and_current_year_races(): void
    {
        $best = $this->classic(1976, 'Japanese Grand Prix', ['score' => 90]);
        $second = $this->classic(2008, 'Brazilian Grand Prix', ['score' => 80]);
        $third = $this->classic(1950, 'Monaco Grand Prix', ['score' => 20]);
        $excluded = $this->classic(1982, 'Austrian Grand Prix', ['score' => 99]);
        $excluded->round->update(['is_excluded_from_classics' => true]);
        $sensitive = $this->classic(1994, 'San Marino Grand Prix', ['score' => 99]);
        MomentSensitivity::factory()->create(['round_id' => $sensitive->round_id]);
        $current = $this->classic(2026, 'Abu Dhabi Grand Prix', ['score' => 99]);

        Livewire::test(ListClassicRaces::class)
            ->assertCanSeeTableRecords([$best, $second, $third], inOrder: true)
            ->assertCanNotSeeTableRecords([$excluded, $sensitive, $current]);
    }

    public function test_it_shows_the_top_candidates_and_the_awards_by_tier(): void
    {
        $race = $this->classic(1976, 'Japanese Grand Prix', ['gold_awards' => 4, 'platinum_awards' => 1]);
        MomentCandidate::factory()->create(['round_id' => $race->round_id, 'type' => 'title_decider', 'comparable_score' => 97]);
        MomentCandidate::factory()->create(['round_id' => $race->round_id, 'type' => 'closest_finish', 'comparable_score' => 12, 'status' => MomentCandidateStatus::Rejected]);

        Livewire::test(ListClassicRaces::class)
            ->assertTableColumnStateSet('top_candidates', ['Title decider 97'], $race)
            ->assertTableColumnStateSet('gold_awards', 4, $race)
            ->assertTableColumnStateSet('platinum_awards', 1, $race);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function classicOn(string $date, string $name, array $attributes = []): ClassicRace
    {
        $round = Round::factory()->for(Season::firstOrCreate(['year' => (int) substr($date, 0, 4)]))->create(['name' => $name, 'date' => $date]);

        return ClassicRace::factory()->for($round)->create($attributes);
    }

    public function test_the_year_column_sorts_both_ways_with_races_of_a_year_in_calendar_order(): void
    {
        $monza1971 = $this->classicOn('1971-09-05', 'Italian Grand Prix', ['score' => 90]);
        $monaco1950 = $this->classicOn('1950-05-21', 'Monaco Grand Prix', ['score' => 10]);
        $hungary2006 = $this->classicOn('2006-08-06', 'Hungarian Grand Prix', ['score' => 50]);
        $silverstone1950 = $this->classicOn('1950-05-13', 'British Grand Prix', ['score' => 80]);
        $spain1971 = $this->classicOn('1971-04-18', 'Spanish Grand Prix', ['score' => 20]);

        Livewire::test(ListClassicRaces::class)
            ->sortTable('round.season.year')
            ->assertCanSeeTableRecords([$silverstone1950, $monaco1950, $spain1971, $monza1971, $hungary2006], inOrder: true)
            ->sortTable('round.season.year', 'desc')
            ->assertCanSeeTableRecords([$hungary2006, $spain1971, $monza1971, $silverstone1950, $monaco1950], inOrder: true);
    }

    public function test_the_race_column_sorts_by_date(): void
    {
        $late = $this->classicOn('1976-10-24', 'Japanese Grand Prix', ['score' => 10]);
        $early = $this->classicOn('1976-01-25', 'Brazilian Grand Prix', ['score' => 90]);
        $middle = $this->classicOn('1982-08-15', 'Austrian Grand Prix', ['score' => 50]);

        Livewire::test(ListClassicRaces::class)
            ->sortTable('round.name')
            ->assertCanSeeTableRecords([$early, $late, $middle], inOrder: true)
            ->sortTable('round.name', 'desc')
            ->assertCanSeeTableRecords([$middle, $late, $early], inOrder: true);
    }

    public function test_pick_is_a_row_button_and_the_other_actions_sit_in_its_menu(): void
    {
        $race = $this->classic(1976, attributes: ['status' => ClassicStatus::Picked, 'picked_at' => now(), 'picked_by' => $this->admin->id]);

        Livewire::test(ListClassicRaces::class)
            ->assertTableActionVisible('markUsed', $race)
            ->assertTableActionVisible('unpick', $race)
            ->assertTableActionVisible('exclude', $race)
            ->assertSee('Mark used')
            ->assertSee('Put back')
            ->assertSee('Exclude');
    }

    public function test_it_filters_by_decade(): void
    {
        $seventies = $this->classic(1976);
        $nineties = $this->classic(1994);

        Livewire::test(ListClassicRaces::class)
            ->filterTable('decade', 1970)
            ->assertCanSeeTableRecords([$seventies])
            ->assertCanNotSeeTableRecords([$nineties]);
    }

    public function test_a_race_is_picked_then_used_with_its_date(): void
    {
        $race = $this->classic(1976);

        Livewire::test(ListClassicRaces::class)
            ->callTableAction('pick', $race)
            ->assertHasNoTableActionErrors()
            ->assertTableActionHidden('pick', $race)
            ->assertTableActionVisible('markUsed', $race);

        $race->refresh();
        $this->assertSame(ClassicStatus::Picked, $race->status);
        $this->assertTrue($race->picker->is($this->admin));
        $this->assertNotNull($race->picked_at);

        Livewire::test(ListClassicRaces::class)
            ->callTableAction('markUsed', $race, ['used_on' => '2026-12-14'])
            ->assertHasNoTableActionErrors()
            ->assertTableActionHidden('pick', $race)
            ->assertTableActionHidden('markUsed', $race)
            ->filterTable('status', 'used')
            ->assertCanSeeTableRecords([$race]);

        $race->refresh();
        $this->assertSame(ClassicStatus::Used, $race->status);
        $this->assertSame('2026-12-14', $race->used_on->toDateString());
    }

    public function test_the_same_race_is_never_picked_twice(): void
    {
        $race = $this->classic(1976);
        $staleCopy = ClassicRace::query()->find($race->id);

        $race->pick($this->admin);

        $this->expectException(InvalidArgumentException::class);
        $staleCopy->pick(User::factory()->create());
    }

    public function test_a_used_race_cannot_be_picked_again_or_put_back(): void
    {
        $race = $this->classic(1976, attributes: ['status' => ClassicStatus::Used, 'used_on' => '2026-01-05']);

        foreach ([fn () => $race->pick($this->admin), fn () => $race->unpick(), fn () => $race->markUsed(now())] as $refused) {
            try {
                $refused();
                $this->fail('A used race must stay used.');
            } catch (InvalidArgumentException) {
            }
        }

        $race->refresh();
        $this->assertSame(ClassicStatus::Used, $race->status);
        $this->assertSame('2026-01-05', $race->used_on->toDateString());
    }

    public function test_a_picked_race_can_be_put_back(): void
    {
        $race = $this->classic(1976, attributes: ['status' => ClassicStatus::Picked, 'picked_at' => now(), 'picked_by' => $this->admin->id]);

        Livewire::test(ListClassicRaces::class)
            ->callTableAction('unpick', $race)
            ->assertTableActionVisible('pick', $race);

        $this->assertNull($race->refresh()->status);
        $this->assertNull($race->picked_by);
    }

    public function test_exclude_takes_the_race_off_the_list_and_the_round_page_includes_it_again(): void
    {
        $race = $this->classic(1976);

        Livewire::test(ListClassicRaces::class)
            ->callTableAction('exclude', $race)
            ->assertCanNotSeeTableRecords([$race]);

        $this->assertTrue($race->round->refresh()->is_excluded_from_classics);

        Livewire::test(ViewRound::class, ['record' => $race->round_id])
            ->assertActionHidden('excludeFromClassics')
            ->callAction('includeInClassics');

        $this->assertFalse($race->round->refresh()->is_excluded_from_classics);

        Livewire::test(ViewRound::class, ['record' => $race->round_id])
            ->callAction('excludeFromClassics');

        $this->assertTrue($race->round->refresh()->is_excluded_from_classics);
    }

    public function test_the_detail_view_lists_every_candidate_and_award_of_the_race(): void
    {
        $race = $this->classic(1976, 'Japanese Grand Prix');
        $other = $this->classic(1977, 'Japanese Grand Prix');
        $hunt = Driver::factory()->create(['given_name' => 'James', 'family_name' => 'Hunt']);
        $session = RaceSession::query()->create(['round_id' => $race->round_id, 'type' => SessionType::Race]);

        $decider = MomentCandidate::factory()->create(['round_id' => $race->round_id, 'type' => 'fewest_starters', 'evidence' => ['starters' => 6, 'entries' => 20], 'driver_id' => $hunt->id, 'comparable_score' => 100]);
        $rejected = MomentCandidate::factory()->create(['round_id' => $race->round_id, 'type' => 'win_drought_ended', 'evidence' => ['starts_before' => 60], 'comparable_score' => 10, 'status' => MomentCandidateStatus::Rejected]);
        $elsewhere = MomentCandidate::factory()->create(['round_id' => $other->round_id]);

        $gold = AchievementAward::factory()->create([
            'race_session_id' => $session->id,
            'achievement_id' => Achievement::factory()->create(['name' => 'Rain Master', 'tier' => AchievementTier::Gold])->id,
            'driver_id' => $hunt->id,
        ]);
        $bronze = AchievementAward::factory()->create(['race_session_id' => $session->id]);
        $pending = AchievementAward::factory()->pending()->create(['race_session_id' => $session->id]);

        $this->get("/_nimda/classics/{$race->id}")->assertOk()->assertSee('1976 Japanese Grand Prix');

        Livewire::test(CandidatesRelationManager::class, ['ownerRecord' => $race, 'pageClass' => ViewClassicRace::class])
            ->assertCanSeeTableRecords([$decider, $rejected], inOrder: true)
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->assertSee('James Hunt');

        Livewire::test(AwardsRelationManager::class, ['ownerRecord' => $race, 'pageClass' => ViewClassicRace::class])
            ->assertCanSeeTableRecords([$gold, $bronze], inOrder: true)
            ->assertCanNotSeeTableRecords([$pending])
            ->assertSee('Rain Master')
            ->assertSee('James Hunt')
            ->assertSee('Gold')
            ->filterTable('status', null)
            ->assertCanSeeTableRecords([$pending]);
    }

    public function test_the_detail_view_says_why_an_excluded_race_is_not_offered(): void
    {
        $race = $this->classic(1994, 'San Marino Grand Prix');
        MomentSensitivity::factory()->create(['round_id' => $race->round_id]);

        Livewire::test(ViewClassicRace::class, ['record' => $race->id])
            ->assertSee('Not offered for Classics: Its weekend is sensitive.')
            ->assertActionHidden('pick');
    }
}
