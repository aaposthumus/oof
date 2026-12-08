<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Slow Food and Fine Dining measure the time a stop lost against the race's
 * median stop, from Jolpica's pit lane times (OpenF1's in a sprint), which
 * are complete, and leave out garage repairs of more than five minutes lost
 * (8 December 2026). The descriptions say so where they still equal the
 * previous text; a CMS edit is kept.
 */
return new class extends Migration
{
    /**
     * Key => [previous description, new description].
     */
    private const DESCRIPTIONS = [
        'slow_food' => [
            'Slowest single pit stop of the season, races and sprints, for the team; stops that served a penalty, under a red flag or ended a race left out; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.',
            'Most time lost in a single pit stop of the season, races and sprints, for the team: its time in the pit lane against the race\'s median stop (a sprint against its Grand Prix); stops under a red flag, that served a penalty or that ended a race, and garage repairs of more than five minutes lost, left out. Always one of the season\'s Fine Dining stops.',
        ],
        'fine_dining' => [
            'Slowest pit stop of the whole weekend, sprint included.',
            'Most time lost in a pit stop of the whole weekend, sprint included: its time in the pit lane against the race\'s median stop (a sprint against its Grand Prix); stops under a red flag, that served a penalty or that ended a race, and garage repairs of more than five minutes lost, left out.',
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $key => [$previous, $description]) {
            DB::table('achievements')->where('key', $key)->where('description', $previous)->update(['description' => $description, 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::DESCRIPTIONS as $key => [$previous, $description]) {
            DB::table('achievements')->where('key', $key)->where('description', $description)->update(['description' => $previous, 'updated_at' => now()]);
        }
    }
};
