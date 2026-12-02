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
        Schema::table('historic_moments', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false)->after('status');
            $table->string('drafted_by_model', 64)->nullable()->after('is_verified');
            $table->timestamp('drafted_at')->nullable()->after('drafted_by_model');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('historic_moments', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'drafted_by_model', 'drafted_at']);
        });
    }
};
