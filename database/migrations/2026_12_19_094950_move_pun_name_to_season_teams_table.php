<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The pun name belongs to a team's season name, not to the lasting team:
 * the lasting Audi was Alfa Romeo in 2023 and Sauber in 2024–2025, each
 * with its own pun. teams.pun_name was never filled.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('season_teams', function (Blueprint $table) {
            $table->string('pun_name')->nullable()->after('name');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('pun_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('pun_name')->nullable()->after('name');
        });

        Schema::table('season_teams', function (Blueprint $table) {
            $table->dropColumn('pun_name');
        });
    }
};
