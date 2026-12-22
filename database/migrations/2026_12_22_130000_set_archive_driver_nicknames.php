<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nicknames and mottos for seven archive drivers, drafts like the others.
 * Nothing changes for a driver who already has a nickname.
 */
return new class extends Migration
{
    /**
     * Jolpica driver id => [nickname, motto].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const array NICKNAMES = [
        'sargeant' => ['ReelDeal', 'Hooked on speed'],
        'de_vries' => ['NyckOfTime', 'Worth the wait'],
        'tsunoda' => ['YukiTalkie', 'Full throttle. Full flavour.'],
        'ocon' => ['Oconquer', 'Made of stubborn stuff'],
        'doohan' => ['JackRabbit', 'Doohan wonders'],
        'zhou' => ['ZhouTime', 'Sneaks up in style'],
        'ryo_hirakawa' => ['RyoundTheClock', 'Built for the long run'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::NICKNAMES as $jolpicaDriverId => [$nickname, $motto]) {
            $driverId = DB::table('drivers')->where('jolpica_driver_id', $jolpicaDriverId)->value('id');

            if ($driverId === null || DB::table('driver_nicknames')->where('driver_id', $driverId)->exists()) {
                continue;
            }

            DB::table('driver_nicknames')->insert([
                'driver_id' => $driverId,
                'nickname' => $nickname,
                'motto' => $motto,
                'stage' => 1,
                'status' => 'active',
                'is_draft' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::NICKNAMES as $jolpicaDriverId => [$nickname]) {
            DB::table('driver_nicknames')
                ->where('nickname', $nickname)
                ->whereIn('driver_id', DB::table('drivers')->where('jolpica_driver_id', $jolpicaDriverId)->select('id'))
                ->delete();
        }
    }
};
