<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The tier base points double (Bronze 20, Silver 50, Gold 100, Platinum
 * 200), so the team-form multipliers (×2, ×1, ×0.5) always give whole
 * points. Every award's points snapshot and every OOFscore total double
 * with them, closed seasons too: the multipliers stay as they are, so
 * that is exactly what a rebuild gives, and every ranking stays the same.
 * The standings hold whole points again.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('achievement_awards')->where('points', '>', 0)->update(['points' => DB::raw('points * 2')]);
        DB::table('oofscore_standings')->update(['points' => DB::raw('points * 2')]);

        Schema::table('oofscore_standings', function (Blueprint $table) {
            $table->unsignedInteger('points')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('oofscore_standings', function (Blueprint $table) {
            $table->decimal('points', 8, 2)->change();
        });

        DB::table('achievement_awards')->where('points', '>', 0)->update(['points' => DB::raw('points / 2')]);
        DB::table('oofscore_standings')->update(['points' => DB::raw('points / 2')]);
    }
};
