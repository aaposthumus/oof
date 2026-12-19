<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The shorter Fool's Gold description. The CMS owns the description, so
 * only the original or the previous catalogue text is replaced; a text
 * edited there is kept.
 */
return new class extends Migration
{
    private const ORIGINAL = 'Fastest in at least one practice session, then qualified P11 or lower (once per weekend).';

    private const PREVIOUS = 'Fastest in at least one practice session, then qualified P11 or lower, and started the race where he qualified or higher: not after a grid penalty (once per weekend).';

    private const NOW = 'Fastest in at least one practice session, then qualified P11 or lower without a grid penalty (once per weekend).';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('achievements')->where('key', 'fools_gold')->whereIn('description', [self::ORIGINAL, self::PREVIOUS])->update(['description' => self::NOW]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('achievements')->where('key', 'fools_gold')->where('description', self::NOW)->update(['description' => self::PREVIOUS]);
    }
};
