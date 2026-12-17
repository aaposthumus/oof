<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The generated headline and intro of a race, one per kind (preview,
     * outcome): what Claude wrote, a hand edit that wins over it, and the
     * facts it was written from.
     */
    public function up(): void
    {
        Schema::create('race_headlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('status', 16);
            $table->string('generated_headline')->nullable();
            $table->text('generated_intro')->nullable();
            $table->string('edited_headline')->nullable();
            $table->text('edited_intro')->nullable();
            $table->json('facts')->nullable();
            $table->string('fingerprint', 64)->nullable();
            $table->json('stamp_ids')->nullable();
            $table->json('problems')->nullable();
            $table->string('model')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['round_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('race_headlines');
    }
};
