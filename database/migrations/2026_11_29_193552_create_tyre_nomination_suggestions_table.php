<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tyre_nomination_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pirelli_press_release_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('hard');
            $table->unsignedTinyInteger('medium');
            $table->unsignedTinyInteger('soft');
            $table->string('status', 16);
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['round_id', 'pirelli_press_release_id'], 'tyre_suggestions_round_release_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tyre_nomination_suggestions');
    }
};
