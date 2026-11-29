<?php

namespace Tests\Feature\Seeders;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Models\Season;
use App\Models\TyreNomination;
use Database\Seeders\TyreNominationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TyreNominationSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function round(int $year, int $roundNumber): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => $year]))->create(['round_number' => $roundNumber]);
    }

    public function test_the_dataset_has_a_valid_nomination_and_a_source_for_every_race_from_2023(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/tyre-nominations.json')), true);

        $this->assertStringContainsString('MIT License', $data['licence']);
        $this->assertCount(84, $data['nominations']);

        foreach ($data['nominations'] as $nomination) {
            $label = "{$nomination['year']} R{$nomination['round']}";
            $this->assertGreaterThanOrEqual(2023, $nomination['year'], $label);
            $this->assertTrue(TyreNomination::isValidSet($nomination['hard'], $nomination['medium'], $nomination['soft']), $label);
            $this->assertMatchesRegularExpression('#^https://#', $nomination['source_url'], $label);

            if ($nomination['year'] >= 2026) {
                $this->assertLessThanOrEqual(5, $nomination['soft'], "{$label}: 2026 has no C6");
            }
        }
    }

    public function test_seeds_the_rounds_by_season_and_round_number(): void
    {
        $imola = $this->round(2025, 7);
        $qatar = $this->round(2026, 22);

        $this->seed(TyreNominationSeeder::class);

        $nomination = $imola->tyreNomination;
        $this->assertSame([4, 5, 6, TyreNominationSource::Dataset, 'https://press.pirelli.com/the-c6-to-make-its-debut-in-imola/'], [$nomination->hard, $nomination->medium, $nomination->soft, $nomination->source_type, $nomination->source_url]);
        $this->assertSame([1, 2, 3, TyreNominationSource::Pirelli], [$qatar->tyreNomination->hard, $qatar->tyreNomination->medium, $qatar->tyreNomination->soft, $qatar->tyreNomination->source_type]);
        $this->assertSame(2, TyreNomination::count());
    }

    public function test_never_overwrites_a_nomination_from_the_fia_or_entered_by_hand(): void
    {
        $manual = TyreNomination::factory()->for($this->round(2025, 7))->manual()->create(['hard' => 3, 'medium' => 4, 'soft' => 5]);
        $fia = TyreNomination::factory()->for($this->round(2025, 8))->fromFia()->create(['hard' => 1, 'medium' => 2, 'soft' => 3]);
        $dataset = TyreNomination::factory()->for($this->round(2025, 9))->create(['hard' => 4, 'medium' => 5, 'soft' => 6]);

        $this->seed(TyreNominationSeeder::class);

        $this->assertSame([3, TyreNominationSource::Manual], [$manual->fresh()->hard, $manual->fresh()->source_type]);
        $this->assertSame([1, TyreNominationSource::Fia], [$fia->fresh()->hard, $fia->fresh()->source_type]);
        $this->assertSame(1, $dataset->fresh()->hard);
    }

    public function test_the_races_checked_against_pirelli_cite_pirelli_and_replace_what_the_fia_reader_stored(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/tyre-nominations-pirelli.json')), true);
        $this->assertSame(range(15, 22), array_column($data['nominations'], 'round'));

        foreach ($data['nominations'] as $nomination) {
            $this->assertStringStartsWith('https://press.pirelli.com/', $nomination['source_url']);
            $this->assertTrue(TyreNomination::isValidSet($nomination['hard'], $nomination['medium'], $nomination['soft']));
        }

        $vegas = TyreNomination::factory()->for($this->round(2026, 21))->fromFia()->create(['hard' => 3, 'medium' => 4, 'soft' => 5]);
        $qatar = TyreNomination::factory()->for($this->round(2026, 22))->manual()->create(['hard' => 2, 'medium' => 3, 'soft' => 4]);

        $this->seed(TyreNominationSeeder::class);

        $this->assertSame([TyreNominationSource::Pirelli, 'https://press.pirelli.com/tyre-compounds-selected-for-the-final-three-races-of-the-season/'], [$vegas->fresh()->source_type, $vegas->fresh()->source_url]);
        $this->assertSame([2, TyreNominationSource::Manual], [$qatar->fresh()->hard, $qatar->fresh()->source_type]);
    }
}
