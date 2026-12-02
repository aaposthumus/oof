<?php

namespace Tests\Feature\Admin;

use App\Enums\MomentCandidateStatus;
use App\Filament\Pages\ThisWeek;
use App\Filament\Resources\HistoricMoments\Pages\ListHistoricMoments;
use App\Filament\Widgets\ThisWeekMoments;
use App\Models\HistoricMoment;
use App\Models\MomentCandidate;
use App\Models\Round;
use App\Models\Season;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ThisWeekPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
    }

    private function round(string $date, string $name = 'Monaco Grand Prix'): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => (int) substr($date, 0, 4)]))->create(['name' => $name, 'date' => $date]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function candidate(string $date, array $attributes = []): MomentCandidate
    {
        return MomentCandidate::factory()->create([
            'round_id' => $this->round($date)->id,
            'evidence' => ['starters' => 6, 'entries' => 20],
            ...$attributes,
        ]);
    }

    public function test_it_opens_on_the_coming_week(): void
    {
        $this->travelTo('2026-12-02 10:00');

        Livewire::test(ThisWeek::class)
            ->assertSet('week', '2026-12-07')
            ->assertSee('Monday 7 December to Sunday 13 December, in any year');
    }

    public function test_the_page_is_reachable_in_the_admin_panel(): void
    {
        $this->get('/_nimda/this-week')->assertOk()->assertSee('This week in history');
    }

    public function test_it_lists_new_and_accepted_candidates_of_the_week_in_any_year_best_first(): void
    {
        $best = $this->candidate('1961-05-14', ['score' => 90, 'comparable_score' => 90]);
        $accepted = $this->candidate('2024-05-12', ['comparable_score' => 60, 'status' => MomentCandidateStatus::Accepted]);
        $tieWinner = $this->candidate('1990-05-13', ['comparable_score' => 40, 'outranked' => 200]);
        $tieLoser = $this->candidate('1995-05-16', ['comparable_score' => 40, 'outranked' => 10]);
        $rejected = $this->candidate('2000-05-15', ['status' => MomentCandidateStatus::Rejected]);
        $blocked = $this->candidate('2001-05-15', ['status' => MomentCandidateStatus::Blocked]);
        $otherWeek = $this->candidate('2002-05-20');

        Livewire::test(ThisWeek::class, ['week' => '2026-05-13'])
            ->assertSet('week', '2026-05-11')
            ->assertCanSeeTableRecords([$best, $accepted, $tieWinner, $tieLoser], inOrder: true)
            ->assertCanNotSeeTableRecords([$rejected, $blocked, $otherWeek])
            ->assertSee('6 of 20 started');
    }

    public function test_a_week_over_new_year_wraps(): void
    {
        $december = $this->candidate('1967-12-30');
        $january = $this->candidate('1968-01-01');
        $outside = $this->candidate('1968-01-05');

        Livewire::test(ThisWeek::class, ['week' => '2026-12-28'])
            ->assertCanSeeTableRecords([$december, $january])
            ->assertCanNotSeeTableRecords([$outside]);
    }

    public function test_previous_next_and_pick_move_the_week(): void
    {
        $previous = $this->candidate('2010-05-06');
        $current = $this->candidate('2010-05-13');

        Livewire::test(ThisWeek::class, ['week' => '2026-05-11'])
            ->assertCanSeeTableRecords([$current])
            ->callAction('previousWeek')
            ->assertSet('week', '2026-05-04')
            ->assertCanSeeTableRecords([$previous])
            ->assertCanNotSeeTableRecords([$current])
            ->callAction('nextWeek')
            ->assertSet('week', '2026-05-11')
            ->callAction('pickWeek', ['day' => '2026-12-31'])
            ->assertSet('week', '2026-12-28');
    }

    public function test_the_sensitive_badge_is_shown(): void
    {
        $this->candidate('2010-05-13', ['is_sensitive' => true, 'sensitivity_note' => 'A marshal was hurt.']);

        Livewire::test(ThisWeek::class, ['week' => '2026-05-11'])->assertSee('Sensitive');
    }

    public function test_accepting_inline_stays_on_the_page(): void
    {
        $candidate = $this->candidate('2010-05-13');

        Livewire::test(ThisWeek::class, ['week' => '2026-05-11'])
            ->callTableAction('accept', $candidate)
            ->assertNoRedirect()
            ->assertDispatched(ThisWeekMoments::REFRESH);

        $this->assertSame(MomentCandidateStatus::Accepted, $candidate->fresh()->status);
        $this->assertSame($candidate->id, HistoricMoment::sole()->moment_candidate_id);
    }

    public function test_rejecting_inline_removes_it_from_the_week(): void
    {
        $candidate = $this->candidate('2010-05-13');

        Livewire::test(ThisWeek::class, ['week' => '2026-05-11'])
            ->callTableAction('reject', $candidate)
            ->assertCanNotSeeTableRecords([$candidate]);

        $this->assertSame(MomentCandidateStatus::Rejected, $candidate->fresh()->status);
    }

    public function test_the_curated_moments_of_the_week_show_status_and_story(): void
    {
        $round = $this->round('1982-05-09');
        $withStory = HistoricMoment::factory()->create(['round_id' => $round->id, 'date' => '1982-05-09', 'title' => 'Told', 'story' => 'Once upon a time.']);
        $empty = HistoricMoment::factory()->create(['round_id' => $round->id, 'date' => '1982-05-10', 'title' => 'Untold', 'story' => '']);
        $otherWeek = HistoricMoment::factory()->create(['round_id' => $round->id, 'date' => '1982-06-01']);

        Livewire::test(ThisWeekMoments::class, ['from' => '2026-05-04'])
            ->assertCanSeeTableRecords([$withStory, $empty], inOrder: true)
            ->assertCanNotSeeTableRecords([$otherWeek])
            ->assertTableColumnStateSet('has_story', true, $withStory)
            ->assertTableColumnStateSet('has_story', false, $empty)
            ->assertSee('To verify')
            ->assertSee('Draft');
    }

    public function test_the_historic_moments_list_filters_on_a_week_sorts_on_date_and_flags_unverified(): void
    {
        $round = $this->round('1982-05-09');
        $inWeek = HistoricMoment::factory()->create(['round_id' => $round->id, 'date' => '1982-05-09']);
        $verified = HistoricMoment::factory()->verified()->create(['round_id' => $round->id, 'date' => '1999-05-04']);
        $otherWeek = HistoricMoment::factory()->verified()->create(['round_id' => $round->id, 'date' => '1982-06-01']);

        Livewire::test(ListHistoricMoments::class)
            ->sortTable('date')
            ->assertCanSeeTableRecords([$inWeek, $otherWeek, $verified], inOrder: true)
            ->assertTableColumnStateSet('to_verify', 'To verify', $inWeek)
            ->assertTableColumnStateNotSet('to_verify', 'To verify', $verified)
            ->filterTable('week', ['day' => '2026-05-06'])
            ->assertCanSeeTableRecords([$inWeek, $verified])
            ->assertCanNotSeeTableRecords([$otherWeek]);
    }
}
