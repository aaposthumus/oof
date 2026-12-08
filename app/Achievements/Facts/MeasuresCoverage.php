<?php

namespace App\Achievements\Facts;

use App\Achievements\SessionData;

/**
 * A fact provider whose facts exist only where the data measured them, and
 * that can say how much of a session it measured (time lost in the pits: 1
 * when the race has its pit data, 0 when it has none). A season aggregate
 * can require a minimum coverage in every session it reads (option
 * coverage) and name the sessions it had to leave out.
 */
interface MeasuresCoverage
{
    /**
     * The measured share of the session, from 0 to 1, or null when there
     * was nothing to measure.
     */
    public function coverage(SessionData $data): ?float;
}
