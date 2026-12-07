<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fastest Food and Slow Food: a season needs at least half of its Grands
 * Prix timed (each with 80% of its pit visits timed), no longer 90%, so a
 * season OpenF1 times for most of its races is decided (7 December 2026).
 * The descriptions say so where they still equal the previous text; a CMS
 * edit is kept.
 */
return new class extends Migration
{
    /**
     * Key => [previous description, new description].
     */
    private const DESCRIPTIONS = [
        'fastest_food' => [
            'Fastest single pit stop of the season, races and sprints, for the team; races with less than 80% of pit visits timed are left out, and a season needs 90% of its races timed.',
            'Fastest single pit stop of the season, races and sprints, for the team; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.',
        ],
        'slow_food' => [
            'Slowest single pit stop of the season, races and sprints, for the team; stops that served a penalty, under a red flag or ended a race left out; races with less than 80% of pit visits timed are left out, and a season needs 90% of its races timed.',
            'Slowest single pit stop of the season, races and sprints, for the team; stops that served a penalty, under a red flag or ended a race left out; Grands Prix with less than 80% of pit visits timed are left out, and a season needs at least half of its Grands Prix timed.',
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
