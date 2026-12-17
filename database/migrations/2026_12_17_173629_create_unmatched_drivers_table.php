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
        Schema::create('unmatched_drivers', function (Blueprint $table) {
            $table->id();
            $table->string('jolpica_driver_id')->unique();
            $table->string('given_name');
            $table->string('family_name');
            $table->string('code', 3)->nullable();
            $table->unsignedSmallInteger('permanent_number')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->string('wikipedia_url')->nullable();
            $table->json('seasons');
            $table->string('status')->index();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('unmatched_drivers');
    }
};
