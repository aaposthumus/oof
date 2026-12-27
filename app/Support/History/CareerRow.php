<?php

namespace App\Support\History;

use App\Support\Cast\CastDriver;

/**
 * One driver in a career ranking of the Hall of Fame and Shame: his place
 * (equal totals share it), his total and in how many seasons he scored
 * it. He shows as in the latest of those seasons, with its link; his team
 * is the latest one he drove for.
 */
class CareerRow
{
    public function __construct(
        public readonly CastDriver $driver,
        public readonly int $position,
        public readonly int $total,
        public readonly int $seasons,
        public readonly ?string $teamPunName = null,
    ) {}
}
