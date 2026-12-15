<?php

namespace App\Support\Races;

use App\Models\Round;
use Carbon\CarbonImmutable;

/**
 * The flag-waver behind the curtain on the race page. The curtain opens when
 * the round's flag-waver post is published (rounds.flag_waver_posted_at);
 * until the posting pipeline exists, and for a race without a post, a fixed
 * time after the race ends (races.flag_waver.reveal_after_hours). Archive
 * seasons are long past that, so every flag-waver there is revealed.
 */
class FlagWaver
{
    public static function revealsAt(Weekend $weekend): CarbonImmutable
    {
        $posted = $weekend->round->flag_waver_posted_at;

        return $posted !== null
            ? CarbonImmutable::parse($posted)
            : $weekend->raceEndsAt()->addHours((int) config('races.flag_waver.reveal_after_hours'));
    }

    public static function isRevealed(Weekend $weekend, CarbonImmutable $now): bool
    {
        return $now->gte(self::revealsAt($weekend));
    }

    /**
     * The flag-waver's name, when one is known for the circuit.
     */
    public static function name(Round $round): ?string
    {
        return config('races.flag_waver.names.'.$round->circuit?->jolpica_circuit_id);
    }
}
