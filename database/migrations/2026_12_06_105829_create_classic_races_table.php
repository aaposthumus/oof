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
        Schema::create('classic_races', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->decimal('candidate_score', 5, 2)->default(0);
            $table->decimal('award_score', 5, 2)->default(0);
            $table->unsignedSmallInteger('candidate_count')->default(0);
            $table->unsignedSmallInteger('bronze_awards')->default(0);
            $table->unsignedSmallInteger('silver_awards')->default(0);
            $table->unsignedSmallInteger('gold_awards')->default(0);
            $table->unsignedSmallInteger('platinum_awards')->default(0);
            $table->unsignedSmallInteger('untiered_awards')->default(0);
            $table->timestamp('scored_at')->nullable();
            $table->string('status')->nullable()->index();
            $table->timestamp('picked_at')->nullable();
            $table->foreignId('picked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('used_on')->nullable();
            $table->timestamps();

            $table->index('score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classic_races');
    }
};
