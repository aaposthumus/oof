<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Team colours per team per season: OpenF1's colour as the default
 * (openf1_colour, muted when shown), and a colour set by hand in the CMS
 * that takes precedence (colour_override, formerly the unused primary_colour).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('season_teams', function (Blueprint $table) {
            $table->renameColumn('primary_colour', 'colour_override');
        });

        Schema::table('season_teams', function (Blueprint $table) {
            $table->char('openf1_colour', 7)->nullable()->after('colour_override');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('season_teams', function (Blueprint $table) {
            $table->dropColumn('openf1_colour');
        });

        Schema::table('season_teams', function (Blueprint $table) {
            $table->renameColumn('colour_override', 'primary_colour');
        });
    }
};
