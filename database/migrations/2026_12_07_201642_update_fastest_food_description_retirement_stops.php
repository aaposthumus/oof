<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fastest Food and Slow Food leave out a stop the car retired on, as Table
 * for One and Fine Dining do (7 December 2026). Slow Food's description
 * already said so; Fastest Food's says it now, where it still equals the
 * previous text; a CMS edit is kept.
 */
return new class extends Migration
{
    private const PREVIOUS = 'Fastest single pit stop of the season, races and sprints, for the team; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.';

    private const DESCRIPTION = 'Fastest single pit stop of the season, races and sprints, for the team; stops that ended a race left out; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('achievements')->where('key', 'fastest_food')->where('description', self::PREVIOUS)->update(['description' => self::DESCRIPTION, 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('achievements')->where('key', 'fastest_food')->where('description', self::DESCRIPTION)->update(['description' => self::PREVIOUS, 'updated_at' => now()]);
    }
};
