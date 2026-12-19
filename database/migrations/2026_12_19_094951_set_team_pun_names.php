<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The pun names visitors see instead of real team names, per season team
 * from 2023 (the first season the site shows), by Jolpica constructor id.
 * A pun already set in the CMS is kept. A later season's team takes the
 * pun of its constructor's latest season (SeasonTeam::booted()).
 */
return new class extends Migration
{
    /**
     * Jolpica constructor id => pun name.
     */
    private const PUN_NAMES = [
        'mclaren' => 'Papaya Party',
        'ferrari' => 'Forza Fever',
        'red_bull' => 'Bull Run',
        'mercedes' => 'Star Struck',
        'aston_martin' => 'Green Machine',
        'alpine' => 'Alp & Away',
        'williams' => 'Iron Will',
        'rb' => 'Mini Moo',
        'haas' => 'Has a Go',
        'audi' => 'Ring Binder',
        'cadillac' => 'Caddy Daddy',
        'alfa' => 'Amore Motore',
        'sauber' => 'Swiss Roll',
        'alphatauri' => 'Moo Couture',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::PUN_NAMES as $constructor => $punName) {
            $this->teamsFrom2023($constructor)->whereNull('pun_name')->update(['pun_name' => $punName]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::PUN_NAMES as $constructor => $punName) {
            $this->teamsFrom2023($constructor)->where('pun_name', $punName)->update(['pun_name' => null]);
        }
    }

    private function teamsFrom2023(string $constructor): Builder
    {
        return DB::table('season_teams')
            ->where('jolpica_constructor_id', $constructor)
            ->whereIn('season_id', DB::table('seasons')->where('year', '>=', 2023)->select('id'));
    }
};
