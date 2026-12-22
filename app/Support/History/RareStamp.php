<?php

namespace App\Support\History;

use App\Models\Achievement;
use App\Support\Races\Earner;
use Illuminate\Support\Collection;

/**
 * One of the rarest OOF stamps since the first season: the stamp (or its
 * lock), how often it was earned, by whom, and its Stamp Book page in the
 * latest season it was earned (none while it is locked).
 */
class RareStamp
{
    /**
     * @param  array<string, mixed>  $stamp  StampView::ofAchievement()
     * @param  Collection<int, array{earner: Earner, times: int}>  $holders  Most earned first
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly array $stamp,
        public readonly int $count,
        public readonly int $latestYear,
        public readonly Collection $holders,
        public readonly bool $locked,
        public readonly ?string $url,
    ) {}
}
