<?php

namespace App\Support\Cast;

use App\Models\Driver;
use App\Models\SeasonTeam;

/**
 * One driver of a season's line-up, with the team and number of his latest
 * stint that season.
 */
class LineupEntry
{
    public function __construct(
        public readonly Driver $driver,
        public readonly SeasonTeam $seasonTeam,
        public readonly ?int $number,
        public readonly bool $isReserve,
        public readonly bool $onGrid,
        public readonly int $roundsRaced,
    ) {}
}
