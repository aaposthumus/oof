<?php

namespace Tests\Feature\Admin;

use App\Enums\HistoricMomentStatus;
use App\Enums\MomentCandidateStatus;
use App\Enums\SessionType;
use App\Excavation\Stories\StoryDrafter;
use App\Excavation\Stories\StoryDraftingFailed;
use App\Excavation\Stories\UnverifiedMomentNotPublishable;
use App\Filament\Pages\ThisWeek;
use App\Filament\Resources\HistoricMoments\Pages\EditHistoricMoment;
use App\Filament\Support\DraftStoryAction;
use App\Filament\Widgets\ThisWeekMoments;
use App\Models\Circuit;
use App\Models\Driver;
use App\Models\HistoricMoment;
use App\Models\MomentCandidate;
use App\Models\MomentSensitivity;
use App\Models\SeasonTeam;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

class DraftStoryTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'admin.emails' => ['admin@example.com'],
            'services.anthropic.key' => 'test-key',
            'services.anthropic.model' => 'claude-sonnet-5-5',
        ]);
        Http::preventStrayRequests();

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
    }

    /**
     * An accepted fewest-starters candidate at the 2005 United States Grand
     * Prix with its race result, and its draft moment.
     *
     * @param  array<string, mixed>  $candidate
     */
    private function moment(array $candidate = []): HistoricMoment
    {
        $round = $this->round(2005, 9, [
            'name' => 'United States Grand Prix',
            'date' => '2005-06-19',
            'circuit_id' => Circuit::factory()->create(['name' => 'Indianapolis Motor Speedway', 'locality' => 'Indianapolis', 'country' => 'USA'])->id,
        ]);
        $session = $this->raceSession(SessionType::Race, $round);
        $ferrari = SeasonTeam::factory()->create(['season_id' => $round->season_id, 'name' => 'Ferrari']);
        $schumacher = Driver::factory()->create(['given_name' => 'Michael', 'family_name' => 'Schumacher']);
        $this->resultFor($this->car($session, 1, $ferrari, $schumacher), ['position' => 1, 'position_text' => '1', 'classification_order' => 1, 'grid' => 5, 'laps_completed' => 73, 'status' => 'Finished', 'points' => 10]);
        $this->resultFor($this->car($session, 9), ['position' => null, 'position_text' => 'W', 'classification_order' => 2, 'status' => 'Injured']);

        return MomentCandidate::factory()->create([
            'round_id' => $round->id,
            'evidence' => ['starters' => 6, 'entries' => 20, 'raw_score' => 70.0],
            ...$candidate,
        ])->accept();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function fakeClaude(array $overrides = []): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-sonnet-5-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
                ['type' => 'text', 'text' => json_encode(['title' => 'Six cars, one very quiet afternoon', 'story' => trim(str_repeat('Only six cars took the start. ', 12))])],
            ],
            'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => 900, 'output_tokens' => 300],
            ...$overrides,
        ])]);
    }

    public function test_without_a_key_the_action_is_disabled_and_says_why(): void
    {
        config(['services.anthropic.key' => null]);
        $moment = $this->moment();

        $test = Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->assertActionVisible('draftStory')
            ->assertActionDisabled('draftStory');

        $this->assertSame(DraftStoryAction::NO_KEY, $test->instance()->getAction('draftStory')->getTooltip());

        $this->expectException(StoryDraftingFailed::class);
        $this->expectExceptionMessage('ANTHROPIC_API_KEY');

        try {
            app(StoryDrafter::class)->draft($moment);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_a_sensitive_moment_is_never_drafted_and_the_page_says_why(): void
    {
        $flagged = $this->moment(['is_sensitive' => true, 'sensitivity_note' => 'A marshal was hurt.']);

        Livewire::test(EditHistoricMoment::class, ['record' => $flagged->getRouteKey()])
            ->assertActionHidden('draftStory')
            ->assertSee(DraftStoryAction::SENSITIVE);

        $this->expectException(StoryDraftingFailed::class);

        try {
            app(StoryDrafter::class)->draft($flagged);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_a_moment_on_a_sensitive_round_has_no_draft_action_in_the_week_list(): void
    {
        $moment = $this->moment();
        MomentSensitivity::factory()->create(['round_id' => $moment->round_id]);

        Livewire::test(ThisWeekMoments::class, ['from' => '2026-06-15'])
            ->assertCanSeeTableRecords([$moment])
            ->assertTableActionHidden('draftStory', $moment);
    }

    public function test_drafting_saves_an_unverified_draft_with_the_model_and_time(): void
    {
        $this->travelTo('2026-12-02 19:30');
        $this->fakeClaude();
        $moment = $this->moment();

        Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->assertActionEnabled('draftStory')
            ->callAction('draftStory')
            ->assertHasNoActionErrors()
            ->assertNotified('Story drafted')
            ->assertSchemaStateSet(['title' => 'Six cars, one very quiet afternoon']);

        $moment->refresh();
        $this->assertSame('Six cars, one very quiet afternoon', $moment->title);
        $this->assertSame(72, StoryDrafter::wordCount($moment->story));
        $this->assertFalse($moment->is_verified);
        $this->assertSame(HistoricMomentStatus::Draft, $moment->status);
        $this->assertSame('claude-sonnet-5-5', $moment->drafted_by_model);
        $this->assertSame('2026-12-02 19:30:00', $moment->drafted_at->toDateTimeString());

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $facts = $request['messages'][0]['content'];

            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->hasHeader('x-api-key', 'test-key')
                && $request->hasHeader('anthropic-version', '2026-10-21')
                && $request->hasHeader('anthropic-beta', 'server-side-fallback-2026-07-01')
                && $request['model'] === 'claude-sonnet-5-5'
                && $request['fallbacks'] === 'default'
                && $request['output_config']['format']['schema']['required'] === ['title', 'story']
                && ! isset($request['temperature'])
                && Str::containsAll($request['system'], ['English', '60 to 90 words', 'never mock', 'State only what the given facts and the editor', 'No quotes', 'thought, felt', 'Open with a hook', 'End on a payoff'], ignoreCase: true)
                && Str::containsAll($facts, ['2005 United States Grand Prix', '2005-06-19', 'Indianapolis Motor Speedway', 'Fewest starters', '6 of 20 started', '"entries": 20', 'Michael Schumacher', 'Ferrari'])
                && ! Str::contains($facts, ['raw_score', 'Injured']);
        });
    }

    public function test_the_prompt_asks_for_an_unlabelled_payoff_that_does_not_repeat_the_hook(): void
    {
        $this->fakeClaude();

        app(StoryDrafter::class)->draft($this->moment());

        Http::assertSent(fn (Request $request): bool => Str::containsAll($request['system'], [
            'End on a payoff: the most striking fact you have not used yet, often one from the editor\'s notes.',
            'Never label the takeaway: no "Remember this", "The lesson", "Bottom line"',
            'The closing sentence must not repeat or rephrase the opening hook.',
        ]) && ! Str::contains($request['system'], 'End with one clear takeaway'));
    }

    public function test_the_prompt_forbids_teammates_and_overtakes_and_gives_constructors_not_teams(): void
    {
        $this->fakeClaude();

        app(StoryDrafter::class)->draft($this->moment());

        Http::assertSent(fn (Request $request): bool => Str::contains($request['system'], 'Never call drivers teammates, and never mention teams or entrants beyond what the facts state explicitly.')
            && Str::contains($request['messages'][0]['content'], '"constructor": "Ferrari"')
            && ! Str::contains($request['messages'][0]['content'], '"team"')
            && Str::contains($request['system'], 'Never turn places gained into passes or overtakes ("passed nine cars"); say "climbed from tenth" or "gained nine places".'));
    }

    public function test_same_round_findings_for_the_driver_age_and_editor_notes_reach_the_request(): void
    {
        $this->fakeClaude();
        $round = $this->round(1959, 9, ['name' => 'United States Grand Prix', 'date' => '1959-12-12']);
        $mclaren = Driver::factory()->create(['given_name' => 'Bruce', 'family_name' => 'McLaren', 'date_of_birth' => '1937-08-30']);
        $trintignant = Driver::factory()->create(['given_name' => 'Maurice', 'family_name' => 'Trintignant']);
        $win = MomentCandidate::factory()->create(['type' => 'first_time_winner', 'round_id' => $round->id, 'driver_id' => $mclaren->id, 'evidence' => ['start_number' => 14, 'career_wins' => 4, 'one_hit_wonder' => false, 'raw_score' => 50]]);
        MomentCandidate::factory()->create(['type' => 'age_record', 'round_id' => $round->id, 'driver_id' => $mclaren->id, 'evidence' => ['records' => 'youngest winner #6', 'record_at_the_time' => 'youngest winner ever at the time, a record until 2003', 'age_years' => 22, 'best_rank' => 6, 'best_record' => 'youngest winner']]);
        MomentCandidate::factory()->create(['type' => 'start_milestone', 'round_id' => $round->id, 'driver_id' => $mclaren->id, 'is_sensitive' => true, 'evidence' => ['start_number' => 100, 'first_to_reach' => false, 'drivers_before' => 3]]);
        MomentCandidate::factory()->create(['type' => 'curious_retirement', 'round_id' => $round->id, 'driver_id' => $trintignant->id, 'evidence' => ['status' => 'Out of fuel', 'classified' => false, 'laps_completed' => 41, 'status_count_in_history' => 9]]);
        MomentCandidate::factory()->create(['type' => 'fewest_finishers', 'round_id' => $round->id, 'evidence' => ['running' => 4, 'starters' => 19]]);
        $moment = $win->accept();

        Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->fillForm(['draft_notes' => 'Founded the McLaren team in 1963.'])
            ->callAction('draftStory')
            ->assertNotified('Story drafted');

        $this->assertSame('Founded the McLaren team in 1963.', $moment->fresh()->draft_notes);
        Http::assertSent(function (Request $request): bool {
            $facts = json_decode(Str::after($request['messages'][0]['content'], "\n\n"), true);

            return $facts['moment']['driver'] === 'Bruce McLaren'
                && $facts['moment']['driver_age_on_the_day'] === '22 years and 104 days'
                && array_column($facts['other_findings'], 'summary') === ['Youngest winner #6; youngest winner ever at the time, a record until 2003, aged 22']
                && $facts['other_findings'][0]['evidence']['record_at_the_time'] === 'youngest winner ever at the time, a record until 2003'
                && $facts['editor_notes'] === 'Founded the McLaren team in 1963.';
        });
    }

    public function test_an_accepted_candidate_can_be_drafted_from_the_this_week_page(): void
    {
        $this->fakeClaude();
        $moment = $this->moment();
        $new = MomentCandidate::factory()->create(['round_id' => $moment->round_id, 'type' => 'other', 'evidence' => []]);

        Livewire::test(ThisWeek::class, ['week' => '2026-06-15'])
            ->assertTableActionHidden('draftStory', $new)
            ->callTableAction('draftStory', $moment->momentCandidate)
            ->assertNotified('Story drafted');

        $this->assertSame('claude-sonnet-5-5', $moment->fresh()->drafted_by_model);
        $this->assertSame(MomentCandidateStatus::Accepted, $moment->momentCandidate->fresh()->status);
    }

    public function test_redrafting_a_published_moment_asks_first_and_takes_it_back_to_an_unverified_draft(): void
    {
        $this->fakeClaude();
        $moment = $this->moment();
        $moment->update(['story' => 'Written by hand.', 'is_verified' => true, 'status' => HistoricMomentStatus::Published]);

        $test = Livewire::test(ThisWeekMoments::class, ['from' => '2026-06-15'])->mountTableAction('draftStory', $moment);

        $this->assertTrue($test->instance()->getMountedAction()->isConfirmationRequired());

        $test->callMountedTableAction();

        $moment->refresh();
        $this->assertSame(HistoricMomentStatus::Draft, $moment->status);
        $this->assertFalse($moment->is_verified);
        $this->assertNotSame('Written by hand.', $moment->story);
    }

    public function test_a_refusal_or_an_api_error_changes_nothing(): void
    {
        $moment = $this->moment();

        $this->fakeClaude(['stop_reason' => 'refusal', 'content' => []]);
        Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->callAction('draftStory')
            ->assertNotified('No story drafted');

        Http::fake(['api.anthropic.com/*' => Http::response(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'Bad model']], 400)]);
        Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->callAction('draftStory')
            ->assertNotified('No story drafted');

        $this->assertNull($moment->fresh()->drafted_by_model);
        $this->assertSame('', $moment->fresh()->story);
    }

    public function test_publishing_requires_a_verified_moment(): void
    {
        $moment = $this->moment();

        Livewire::test(EditHistoricMoment::class, ['record' => $moment->getRouteKey()])
            ->fillForm(['status' => HistoricMomentStatus::Published->value, 'is_verified' => false])
            ->call('save')
            ->assertHasFormErrors(['status'])
            ->fillForm(['status' => HistoricMomentStatus::Published->value, 'is_verified' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(HistoricMomentStatus::Published, $moment->fresh()->status);

        $this->expectException(UnverifiedMomentNotPublishable::class);
        HistoricMoment::factory()->create(['status' => HistoricMomentStatus::Published, 'is_verified' => false]);
    }
}
