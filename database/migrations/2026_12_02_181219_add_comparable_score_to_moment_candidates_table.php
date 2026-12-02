<?php

use App\Excavation\ExcavationRunner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Fills the new columns for the candidates already
     * stored, by ranking every type again.
     */
    public function up(): void
    {
        Schema::table('moment_candidates', function (Blueprint $table) {
            $table->decimal('comparable_score', 5, 2)->default(0)->after('score');
            $table->unsignedInteger('outranked')->default(0)->after('comparable_score');

            $table->index(['status', 'comparable_score']);
        });

        app(ExcavationRunner::class)->rescoreAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moment_candidates', function (Blueprint $table) {
            $table->dropIndex(['status', 'comparable_score']);
            $table->dropColumn(['comparable_score', 'outranked']);
        });
    }
};
