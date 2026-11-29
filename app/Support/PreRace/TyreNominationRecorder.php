<?php

namespace App\Support\PreRace;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Models\TyreNomination;
use InvalidArgumentException;

/**
 * Stores a round's tyre nomination unless the round has one from a source
 * of higher precedence: manual, then the FIA, then the open dataset.
 */
class TyreNominationRecorder
{
    /**
     * @return bool Whether the nomination was stored
     *
     * @throws InvalidArgumentException for C-numbers that are not a valid nomination
     */
    public function record(Round $round, int $hard, int $medium, int $soft, TyreNominationSource $source, ?string $sourceUrl): bool
    {
        if (! TyreNomination::isValidSet($hard, $medium, $soft)) {
            throw new InvalidArgumentException("C{$hard}/C{$medium}/C{$soft} is not a nomination: three compounds from C1 to C6, hardest first.");
        }

        $existing = $round->tyreNomination()->first();

        if ($existing !== null && $existing->source_type->precedence() > $source->precedence()) {
            return false;
        }

        TyreNomination::updateOrCreate(['round_id' => $round->id], [
            'hard' => $hard,
            'medium' => $medium,
            'soft' => $soft,
            'source_type' => $source,
            'source_url' => $sourceUrl,
        ]);

        return true;
    }
}
