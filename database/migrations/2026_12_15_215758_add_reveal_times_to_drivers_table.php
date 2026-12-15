<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a driver is revealed on the site: the moment his reveal Reel is
 * published (reveal_reel_posted_at, set by the posting pipeline), or until
 * that pipeline exists the reveal time set by hand in the CMS (reveal_at).
 * A driver with neither counts as revealed.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->timestamp('reveal_at')->nullable()->after('wikipedia_url');
            $table->timestamp('reveal_reel_posted_at')->nullable()->after('reveal_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['reveal_at', 'reveal_reel_posted_at']);
        });
    }
};
