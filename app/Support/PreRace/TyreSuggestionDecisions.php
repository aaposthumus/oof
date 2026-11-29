<?php

namespace App\Support\PreRace;

use App\Enums\TyreNominationSource;
use App\Enums\TyreSuggestionStatus;
use App\Models\TyreNomination;
use App\Models\TyreNominationSuggestion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * What can be done with a suggestion read from a Pirelli release. Only a
 * round without a nomination takes one from a suggestion: a suggestion never
 * replaces a nomination, whatever its source.
 */
class TyreSuggestionDecisions
{
    /**
     * The suggestion becomes the round's nomination, as a Pirelli announcement.
     *
     * @throws LogicException when the round has a nomination already
     */
    public function confirm(TyreNominationSuggestion $suggestion): TyreNomination
    {
        return $this->nominate($suggestion, $suggestion->hard, $suggestion->medium, $suggestion->soft, TyreNominationSource::Pirelli, TyreSuggestionStatus::Confirmed);
    }

    /**
     * Other C-numbers than suggested become the round's nomination, as an
     * entry by hand that keeps the release as its source.
     *
     * @throws LogicException when the round has a nomination already
     * @throws InvalidArgumentException for C-numbers that are not a nomination
     */
    public function correct(TyreNominationSuggestion $suggestion, int $hard, int $medium, int $soft): TyreNomination
    {
        if (! TyreNomination::isValidSet($hard, $medium, $soft)) {
            throw new InvalidArgumentException("C{$hard}/C{$medium}/C{$soft} is not a nomination: three compounds from C1 to C6, hardest first.");
        }

        return $this->nominate($suggestion, $hard, $medium, $soft, TyreNominationSource::Manual, TyreSuggestionStatus::Corrected);
    }

    public function dismiss(TyreNominationSuggestion $suggestion): void
    {
        $suggestion->update(['status' => TyreSuggestionStatus::Dismissed, 'decided_at' => now()]);
    }

    private function nominate(TyreNominationSuggestion $suggestion, int $hard, int $medium, int $soft, TyreNominationSource $source, TyreSuggestionStatus $status): TyreNomination
    {
        return DB::transaction(function () use ($suggestion, $hard, $medium, $soft, $source, $status) {
            $suggestion->loadMissing(['round', 'release']);

            if ($suggestion->round->tyreNomination()->lockForUpdate()->exists()) {
                throw new LogicException('This round has a nomination already; correct that one instead.');
            }

            // Decided first, so the nomination's saved event settles only the round's other suggestions.
            $suggestion->update(['status' => $status, 'decided_at' => now()]);

            return TyreNomination::create([
                'round_id' => $suggestion->round_id,
                'hard' => $hard,
                'medium' => $medium,
                'soft' => $soft,
                'source_type' => $source,
                'source_url' => $suggestion->release->url,
            ]);
        });
    }
}
