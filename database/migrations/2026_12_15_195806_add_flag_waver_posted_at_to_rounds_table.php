<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the round's flag-waver post was published: the race page's curtain
 * opens then. Empty until the posting pipeline exists; the page then opens
 * the curtain a fixed time after the race (config races.flag_waver).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->timestamp('flag_waver_posted_at')->nullable()->after('is_excluded_from_classics');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table) {
            $table->dropColumn('flag_waver_posted_at');
        });
    }
};
