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
        Schema::create('pirelli_press_releases', function (Blueprint $table) {
            $table->id();
            $table->string('url', 512)->unique();
            $table->string('title');
            $table->dateTime('published_at');
            $table->dateTime('modified_at')->nullable();
            $table->dateTime('checked_at');
            $table->unsignedTinyInteger('suggestions_found')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pirelli_press_releases');
    }
};
