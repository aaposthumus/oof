<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Sets the 2026 second team colours to the draft secondary (suit) colours of
 * the concept doc (docs/oof-concept.md, "Team colours 2026"). A second
 * colour already set in the CMS is kept.
 */
return new class extends Migration
{
    /**
     * Jolpica constructor id => secondary (suit) colour, 2026.
     */
    private const SECONDARY_2026 = [
        'red_bull' => '#D7263D',
        'mercedes' => '#C0C5CA',
        'ferrari' => '#FFD100',
        'mclaren' => '#1A1A1A',
        'aston_martin' => '#CEDC00',
        'alpine' => '#FF87BC',
        'williams' => '#F2F6FB',
        'rb' => '#1E5BC6',
        'haas' => '#D7263D',
        'audi' => '#111111',
        'cadillac' => '#F4F1E8',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::SECONDARY_2026 as $constructor => $colour) {
            $this->teams2026($constructor)->whereNull('secondary_colour_override')->update(['secondary_colour_override' => $colour]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::SECONDARY_2026 as $constructor => $colour) {
            $this->teams2026($constructor)->where('secondary_colour_override', $colour)->update(['secondary_colour_override' => null]);
        }
    }

    private function teams2026(string $constructor): Builder
    {
        return DB::table('season_teams')
            ->where('jolpica_constructor_id', $constructor)
            ->whereIn('season_id', DB::table('seasons')->where('year', 2026)->select('id'));
    }
};
