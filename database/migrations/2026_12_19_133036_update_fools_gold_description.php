<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fool's Gold is no longer earned after a grid drop: the description says
 * so. The CMS owns the description, so a text edited there is kept.
 */
return new class extends Migration
{
    private const BEFORE = 'Fastest in at least one practice session, then qualified P11 or lower (once per weekend).';

    private const AFTER = 'Fastest in at least one practice session, then qualified P11 or lower, and started the race where he qualified or higher: not after a grid penalty (once per weekend).';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('achievements')->where('key', 'fools_gold')->where('description', self::BEFORE)->update(['description' => self::AFTER]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('achievements')->where('key', 'fools_gold')->where('description', self::AFTER)->update(['description' => self::BEFORE]);
    }
};
