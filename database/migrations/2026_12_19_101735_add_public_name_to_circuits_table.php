<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The name visitors see for a circuit whose real name holds a team name:
 * the short place name. The site never shows a real team name.
 */
return new class extends Migration
{
    /**
     * Jolpica circuit id => public name.
     */
    private const PUBLIC_NAMES = [
        'red_bull_ring' => 'Spielberg',
        'imola' => 'Imola',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('circuits', function (Blueprint $table) {
            $table->string('public_name')->nullable()->after('name');
        });

        foreach (self::PUBLIC_NAMES as $circuit => $publicName) {
            DB::table('circuits')->where('jolpica_circuit_id', $circuit)->update(['public_name' => $publicName]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('circuits', function (Blueprint $table) {
            $table->dropColumn('public_name');
        });
    }
};
