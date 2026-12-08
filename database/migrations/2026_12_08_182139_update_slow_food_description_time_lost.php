<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Slow Food measures the time a stop lost against the race's median stop,
 * from Jolpica's pit lane times (OpenF1's in a sprint), which are complete,
 * so the OpenF1 timing gate is gone (8 December 2026). The description says
 * so where it still equals the previous text; a CMS edit is kept.
 */
return new class extends Migration
{
    private const PREVIOUS = 'Slowest single pit stop of the season, races and sprints, for the team; stops that served a penalty, under a red flag or ended a race left out; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.';

    private const DESCRIPTION = 'Most time lost in a single pit stop of the season, races and sprints, for the team: its time in the pit lane against the race\'s median stop (a sprint against its Grand Prix); stops under a red flag, that served a penalty or that ended a race left out.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('achievements')->where('key', 'slow_food')->where('description', self::PREVIOUS)->update(['description' => self::DESCRIPTION, 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('achievements')->where('key', 'slow_food')->where('description', self::DESCRIPTION)->update(['description' => self::PREVIOUS, 'updated_at' => now()]);
    }
};
