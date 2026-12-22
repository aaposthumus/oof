<?php

namespace App\Support\History;

use App\Models\Achievement;
use App\Support\Races\Earner;
use Illuminate\Support\Collection;

/**
 * One of the rarest stamps of a shelf since the first season: the stamp
 * (or its lock), how often it was earned in all, and its holders, one
 * entry per recipient and season with the Stamp Book page of that stamp
 * in that season (Stamp Book pages are per season).
 */
class RareStamp
{
    /**
     * @param  array<string, mixed>  $stamp  StampView::ofAchievement()
     * @param  Collection<int, array{earner: Earner, year: int, times: int, url: string}>  $holders  Newest season first
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly array $stamp,
        public readonly int $count,
        public readonly int $latestYear,
        public readonly Collection $holders,
        public readonly bool $locked,
    ) {}
}
