<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A team's second colour per season, set by hand in the CMS (the unused
 * secondary_colour, renamed). Rings and bars use it when the team colour is
 * near-white on the cream page (TeamColour::forPage).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('season_teams', function (Blueprint $table) {
            $table->renameColumn('secondary_colour', 'secondary_colour_override');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('season_teams', function (Blueprint $table) {
            $table->renameColumn('secondary_colour_override', 'secondary_colour');
        });
    }
};
