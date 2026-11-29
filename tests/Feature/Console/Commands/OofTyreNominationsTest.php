<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Models\Season;
use App\Models\TyreNomination;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class OofTyreNominationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PREVIEW = '/system/files/decision-document/2026_s%C3%A3o_paulo_grand_prix_-_competition_notes_-_pirelli_preview';

    protected function setUp(): void
    {
        parent::setUp();

        config(['fia.min_request_interval_ms' => 0, 'fia.pdf_to_text' => ['gs']]);
        $this->travelTo('2026-11-03 09:20:00');
        Http::preventStrayRequests();
        Process::fake(['*' => Process::result(file_get_contents(base_path('tests/Fixtures/fia/pirelli_preview_2026_qatar.txt')))]);
    }

    /**
     * Fake the FIA site: the championship page links the 2026 season, and the
     * São Paulo event page lists these Pirelli previews. Any other event page has none.
     *
     * @param  list<string>  $previews  Document paths without ".pdf"
     */
    private function fakeFia(array $previews): void
    {
        Http::fake(['www.fia.com/*' => function (Request $request) use ($previews) {
            $path = rawurldecode(parse_url($request->url(), PHP_URL_PATH));

            return match (true) {
                str_ends_with($path, '.pdf') => Http::response('%PDF-1.4 fake'),
                str_ends_with($path, '/event/São Paulo Grand Prix') => Http::response(implode("\n", array_map(fn (string $preview) => '<a href="'.rawurldecode($preview).'.pdf">Pirelli Preview</a>', $previews))),
                str_contains($path, '/event/') => Http::response('<a href="/system/files/decision-document/2026_other_-_final_starting_grid.pdf">Grid</a>'),
                default => Http::response('<a href="/documents/championships/fia-formula-one-world-championship-14/season/season-2025-2071">2025</a><a href="/documents/championships/fia-formula-one-world-championship-14/season/season-2026-2072">2026</a>'),
            };
        }]);
    }

    private function brazil(): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => 2026]))->create(['round_number' => 20, 'name' => 'Brazilian Grand Prix', 'jolpica_race_name' => 'Brazilian Grand Prix', 'date' => '2026-11-08']);
    }

    public function test_reads_the_latest_pirelli_preview_of_this_race_weeks_round(): void
    {
        $round = $this->brazil();
        $this->fakeFia([self::PREVIEW, self::PREVIEW.'_v2']);

        $this->artisan('oof:tyre-nominations')->assertSuccessful();

        $nomination = $round->tyreNomination;
        $this->assertSame([1, 2, 3, TyreNominationSource::Fia], [$nomination->hard, $nomination->medium, $nomination->soft, $nomination->source_type]);
        $this->assertSame('https://www.fia.com/system/files/decision-document/2026_são_paulo_grand_prix_-_competition_notes_-_pirelli_preview_v2.pdf', $nomination->source_url);
        Http::assertSent(fn (Request $request) => str_contains(rawurldecode($request->url()), 'season/season-2026-2072/event/São Paulo Grand Prix'));
        Http::assertSent(fn (Request $request) => $request->header('User-Agent') === ['OOFONE/1.0 theoofone.com']);
    }

    public function test_a_nomination_entered_by_hand_is_kept(): void
    {
        $round = $this->brazil();
        TyreNomination::factory()->for($round)->manual()->create(['hard' => 2, 'medium' => 3, 'soft' => 4]);
        $this->fakeFia([self::PREVIEW]);

        $this->artisan('oof:tyre-nominations', ['--season' => 2026, '--round' => 20])
            ->expectsOutputToContain('the nomination entered by hand is kept')
            ->assertSuccessful();

        $this->assertSame([2, TyreNominationSource::Manual], [$round->tyreNomination->hard, $round->tyreNomination->source_type]);
    }

    public function test_a_preview_not_published_yet_is_tried_again_the_next_day(): void
    {
        $round = $this->brazil();
        $this->fakeFia([]);

        $this->artisan('oof:tyre-nominations')
            ->expectsOutputToContain('no Pirelli preview published yet')
            ->assertSuccessful();

        $this->assertNull($round->tyreNomination);
    }

    public function test_only_looks_for_rounds_of_this_race_week_without_a_nomination(): void
    {
        $this->brazil();
        Round::factory()->for(Season::firstOrCreate(['year' => 2026]))->create(['round_number' => 21, 'date' => '2026-11-22']);
        TyreNomination::factory()->for(Round::factory()->for(Season::firstOrCreate(['year' => 2026]))->create(['round_number' => 19, 'date' => '2026-11-05']))->create();
        $this->fakeFia([self::PREVIEW]);

        $this->artisan('oof:tyre-nominations')->assertSuccessful();

        Http::assertSentCount(3);
    }

    public function test_a_preview_without_a_compound_table_asks_for_a_manual_entry(): void
    {
        $round = $this->brazil();
        $this->fakeFia([self::PREVIEW]);
        Process::fake(['*' => Process::result('Pirelli Preview, no table')]);

        $this->artisan('oof:tyre-nominations')
            ->expectsOutputToContain('no compound table found')
            ->assertSuccessful();

        $this->assertNull($round->tyreNomination);
    }
}
