<?php

namespace Tests\Feature\Admin;

use App\Enums\TyreNominationSource;
use App\Enums\TyreSuggestionStatus;
use App\Filament\Resources\TyreNominations\Pages\CreateTyreNomination;
use App\Filament\Resources\TyreNominations\Pages\EditTyreNomination;
use App\Filament\Resources\TyreNominations\Pages\ListTyreNominations;
use App\Filament\Resources\TyreNominations\Widgets\OpenTyreSuggestions;
use App\Models\PirelliPressRelease;
use App\Models\Round;
use App\Models\Season;
use App\Models\TyreNomination;
use App\Models\TyreNominationSuggestion;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TyreNominationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.emails' => ['admin@example.com']]);

        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
    }

    private function round(): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => 2026]))->create(['round_number' => 23, 'name' => 'Abu Dhabi Grand Prix']);
    }

    public function test_lists_the_nominations(): void
    {
        $nomination = TyreNomination::factory()->for($this->round())->create();

        Livewire::test(ListTyreNominations::class)->assertCanSeeTableRecords([$nomination]);
    }

    public function test_a_nomination_entered_by_hand_is_manual(): void
    {
        $round = $this->round();

        Livewire::test(CreateTyreNomination::class)
            ->fillForm(['round_id' => $round->id, 'hard' => 3, 'medium' => 4, 'soft' => 5, 'source_url' => 'https://press.pirelli.com/tyre-compounds-selected-for-the-final-three-races-of-the-season/'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame([3, 4, 5, TyreNominationSource::Manual], [$round->tyreNomination->hard, $round->tyreNomination->medium, $round->tyreNomination->soft, $round->tyreNomination->source_type]);
    }

    public function test_a_correction_makes_an_automatic_nomination_manual(): void
    {
        $nomination = TyreNomination::factory()->for($this->round())->fromFia()->create(['hard' => 1, 'medium' => 2, 'soft' => 3]);

        Livewire::test(EditTyreNomination::class, ['record' => $nomination->getRouteKey()])
            ->fillForm(['hard' => 2, 'medium' => 3, 'soft' => 4])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([2, TyreNominationSource::Manual], [$nomination->fresh()->hard, $nomination->fresh()->source_type]);
    }

    public function test_the_hard_compound_must_be_the_hardest(): void
    {
        Livewire::test(CreateTyreNomination::class)
            ->fillForm(['round_id' => $this->round()->id, 'hard' => 4, 'medium' => 3, 'soft' => 5])
            ->call('create')
            ->assertHasFormErrors(['hard', 'medium', 'soft']);

        $this->assertSame(0, TyreNomination::count());
    }

    private function suggestion(Round $round, array $attributes = []): TyreNominationSuggestion
    {
        $release = PirelliPressRelease::firstWhere('url', 'https://press.pirelli.com/tyre-compounds-selected-for-the-final-three-races-of-the-season/')
            ?? PirelliPressRelease::factory()->create(['url' => 'https://press.pirelli.com/tyre-compounds-selected-for-the-final-three-races-of-the-season/', 'title' => 'Tyre compounds selected for the final three races of the season']);

        return TyreNominationSuggestion::factory()->for($round)->for($release, 'release')->create(['hard' => 3, 'medium' => 4, 'soft' => 5, ...$attributes]);
    }

    public function test_the_page_shows_the_open_suggestions_with_their_release(): void
    {
        $pending = $this->suggestion($this->round());
        $dismissed = $this->suggestion(Round::factory()->for(Season::firstOrCreate(['year' => 2026]))->create(['round_number' => 22]), ['status' => TyreSuggestionStatus::Dismissed]);

        Livewire::test(ListTyreNominations::class)->assertSeeLivewire(OpenTyreSuggestions::class);
        Livewire::test(OpenTyreSuggestions::class)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$dismissed])
            ->assertSee('Tyre compounds selected for the final three races of the season')
            ->assertSee('C3 / C4 / C5');
    }

    public function test_confirming_a_suggestion_makes_it_the_rounds_nomination_from_pirelli(): void
    {
        $round = $this->round();
        $suggestion = $this->suggestion($round);

        Livewire::test(OpenTyreSuggestions::class)->callTableAction('confirm', $suggestion)->assertNotified('Nomination confirmed');

        $nomination = $round->tyreNomination;
        $this->assertSame([3, 4, 5, TyreNominationSource::Pirelli, 'https://press.pirelli.com/tyre-compounds-selected-for-the-final-three-races-of-the-season/'], [$nomination->hard, $nomination->medium, $nomination->soft, $nomination->source_type, $nomination->source_url]);
        $this->assertSame(TyreSuggestionStatus::Confirmed, $suggestion->fresh()->status);
    }

    public function test_correcting_a_suggestion_stores_the_corrected_nomination_by_hand(): void
    {
        $round = $this->round();
        $suggestion = $this->suggestion($round);

        Livewire::test(OpenTyreSuggestions::class)
            ->callTableAction('correct', $suggestion, ['hard' => 2, 'medium' => 3, 'soft' => 4])
            ->assertHasNoTableActionErrors();

        $this->assertSame([2, TyreNominationSource::Manual], [$round->tyreNomination->hard, $round->tyreNomination->source_type]);
        $this->assertSame(TyreSuggestionStatus::Corrected, $suggestion->fresh()->status);
    }

    public function test_a_suggestion_never_replaces_a_nomination(): void
    {
        $round = $this->round();
        $suggestion = $this->suggestion($round);
        TyreNomination::factory()->for($round)->manual()->create(['hard' => 2, 'medium' => 3, 'soft' => 4]);

        $this->assertSame(TyreSuggestionStatus::Differs, $suggestion->fresh()->status);
        Livewire::test(OpenTyreSuggestions::class)
            ->assertTableActionHidden('confirm', $suggestion)
            ->assertTableActionHidden('correct', $suggestion)
            ->assertTableActionVisible('openNomination', $suggestion)
            ->callTableAction('dismiss', $suggestion);

        $this->assertSame([2, TyreNominationSource::Manual], [$round->tyreNomination->fresh()->hard, $round->tyreNomination->fresh()->source_type]);
        $this->assertSame(TyreSuggestionStatus::Dismissed, $suggestion->fresh()->status);
    }

    public function test_a_nomination_entered_by_hand_settles_the_rounds_suggestion(): void
    {
        $round = $this->round();
        $suggestion = $this->suggestion($round);

        Livewire::test(CreateTyreNomination::class)
            ->fillForm(['round_id' => $round->id, 'hard' => 3, 'medium' => 4, 'soft' => 5])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(TyreSuggestionStatus::Matched, $suggestion->fresh()->status);
    }
}
