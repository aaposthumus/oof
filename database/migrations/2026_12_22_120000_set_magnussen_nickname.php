<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Magnussen's nickname is Kevlar, motto "Nobody gets through", a draft like
 * the others. Nothing changes when he already has a nickname.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driverId = DB::table('drivers')->where('jolpica_driver_id', 'kevin_magnussen')->value('id');

        if ($driverId === null || DB::table('driver_nicknames')->where('driver_id', $driverId)->exists()) {
            return;
        }

        DB::table('driver_nicknames')->insert([
            'driver_id' => $driverId,
            'nickname' => 'Kevlar',
            'motto' => 'Nobody gets through',
            'stage' => 1,
            'status' => 'active',
            'is_draft' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('driver_nicknames')
            ->where('nickname', 'Kevlar')
            ->whereIn('driver_id', DB::table('drivers')->where('jolpica_driver_id', 'kevin_magnussen')->select('id'))
            ->delete();
    }
};
