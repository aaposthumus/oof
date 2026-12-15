<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ricciardo's nickname is DannyBadger (decided 15 December 2026), a draft
 * like the others. Nothing changes when he already has a nickname.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driverId = DB::table('drivers')->where('jolpica_driver_id', 'ricciardo')->value('id');

        if ($driverId === null || DB::table('driver_nicknames')->where('driver_id', $driverId)->exists()) {
            return;
        }

        DB::table('driver_nicknames')->insert([
            'driver_id' => $driverId,
            'nickname' => 'DannyBadger',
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
            ->where('nickname', 'DannyBadger')
            ->whereIn('driver_id', DB::table('drivers')->where('jolpica_driver_id', 'ricciardo')->select('id'))
            ->delete();
    }
};
