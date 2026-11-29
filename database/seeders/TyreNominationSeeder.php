<?php

namespace Database\Seeders;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Support\PreRace\TyreNominationRecorder;
use Illuminate\Database\Seeder;

/**
 * Pirelli's dry compound nominations from 2023 onwards, matched by season and
 * round number, from two files in database/seeders/data:
 * - tyre-nominations.json: the open ARIS dataset (MIT, with its licence and
 *   a source URL per race), stored as source dataset;
 * - tyre-nominations-pirelli.json: races checked by hand against Pirelli's
 *   own announcement, stored as source pirelli.
 * A nomination of a higher precedence (one entered by hand) is never overwritten.
 * Run with: php artisan db:seed --class=TyreNominationSeeder
 */
class TyreNominationSeeder extends Seeder
{
    /** @var array<string, TyreNominationSource> */
    public const DATA_FILES = [
        'seeders/data/tyre-nominations.json' => TyreNominationSource::Dataset,
        'seeders/data/tyre-nominations-pirelli.json' => TyreNominationSource::Pirelli,
    ];

    public function run(TyreNominationRecorder $recorder): void
    {
        foreach (self::DATA_FILES as $file => $source) {
            $this->seedFile($recorder, $file, $source);
        }
    }

    private function seedFile(TyreNominationRecorder $recorder, string $file, TyreNominationSource $source): void
    {
        $data = json_decode(file_get_contents(database_path($file)), true, flags: JSON_THROW_ON_ERROR);
        $stored = 0;
        $missing = [];

        foreach ($data['nominations'] as $nomination) {
            $round = Round::query()
                ->whereHas('season', fn ($query) => $query->where('year', $nomination['year']))
                ->where('round_number', $nomination['round'])
                ->first();

            if ($round === null) {
                $missing[] = "{$nomination['year']} round {$nomination['round']} ({$nomination['event']})";

                continue;
            }

            $stored += (int) $recorder->record($round, $nomination['hard'], $nomination['medium'], $nomination['soft'], $source, $nomination['source_url']);
        }

        $this->command?->info("Tyre nominations: {$stored} stored from {$file} ({$source->label()}).");

        if ($missing !== []) {
            $this->command?->warn('No round for: '.implode(', ', $missing));
        }
    }
}
