<?php

use App\Support\TeamColour;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Fills each season team's OpenF1 colour from the OpenF1 data already
 * normalized, and sets the 2026 colour overrides to the draft primary (car)
 * colours of the concept doc (docs/oof-concept.md, "Team colours 2026").
 * An override already set in the CMS is kept.
 */
return new class extends Migration
{
    /**
     * Jolpica constructor id => primary (car) colour, 2026.
     */
    private const OVERRIDES_2026 = [
        'red_bull' => '#1B2A55',
        'mercedes' => '#00A19C',
        'ferrari' => '#DC0000',
        'mclaren' => '#FF8000',
        'aston_martin' => '#00594F',
        'alpine' => '#0078C1',
        'williams' => '#005AFF',
        'rb' => '#EDF1F8',
        'haas' => '#F7F0EC',
        'audi' => '#8A9199',
        'cadillac' => '#0E0E0E',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        TeamColour::syncFromOpenF1();

        foreach (self::OVERRIDES_2026 as $constructor => $colour) {
            $this->teams2026($constructor)->whereNull('colour_override')->update(['colour_override' => $colour]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::OVERRIDES_2026 as $constructor => $colour) {
            $this->teams2026($constructor)->where('colour_override', $colour)->update(['colour_override' => null]);
        }
    }

    private function teams2026(string $constructor): Builder
    {
        return DB::table('season_teams')
            ->where('jolpica_constructor_id', $constructor)
            ->whereIn('season_id', DB::table('seasons')->where('year', 2026)->select('id'));
    }
};
