<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fastest Food is awarded by hand only, from the official DHL Fastest Pit
 * Stop Award (7 December 2026): the achievement becomes manual, with the new
 * description, and the awards the engine gave it are removed in every
 * season. Season awards never count in the OOFscore, so no standings change.
 */
return new class extends Migration
{
    private const DESCRIPTION = 'The team with the season\'s fastest pit stop, from the official DHL Fastest Pit Stop Award.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $id = DB::table('achievements')->where('key', 'fastest_food')->value('id');

        if ($id === null) {
            return;
        }

        DB::table('achievements')->where('id', $id)->update([
            'description' => self::DESCRIPTION,
            'is_manual' => true,
            'data_sources' => json_encode([]),
            'available_from' => 1950,
            'updated_at' => now(),
        ]);

        DB::table('achievement_awards')->where('achievement_id', $id)->where('source', 'engine')->delete();
    }

    /**
     * Reverse the migrations. The removed awards come back with the next run
     * of the earlier engine.
     */
    public function down(): void
    {
        DB::table('achievements')->where('key', 'fastest_food')->update(['is_manual' => false, 'updated_at' => now()]);
    }
};
