<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every try of the last generation, with what Claude wrote and why the
 * check rejected it, not only the reasons of the last try.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('race_headlines', function (Blueprint $table) {
            $table->json('tries')->nullable()->after('problems');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('race_headlines', function (Blueprint $table) {
            $table->dropColumn('tries');
        });
    }
};
