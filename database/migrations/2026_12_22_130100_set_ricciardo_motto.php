<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ricciardo's DannyBadger was created without a motto: it is "Send it with a
 * smile". A motto already written is left alone.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('driver_nicknames')
            ->where('nickname', 'DannyBadger')
            ->whereNull('motto')
            ->whereIn('driver_id', DB::table('drivers')->where('jolpica_driver_id', 'ricciardo')->select('id'))
            ->update(['motto' => 'Send it with a smile', 'updated_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('driver_nicknames')
            ->where('nickname', 'DannyBadger')
            ->where('motto', 'Send it with a smile')
            ->whereIn('driver_id', DB::table('drivers')->where('jolpica_driver_id', 'ricciardo')->select('id'))
            ->update(['motto' => null, 'updated_at' => now()]);
    }
};
