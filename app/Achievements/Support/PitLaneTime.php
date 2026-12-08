<?php

namespace App\Achievements\Support;

/**
 * One pit stop of a race or sprint with its time in the pit lane, from
 * Jolpica (a Grand Prix) or OpenF1 (a sprint).
 */
final readonly class PitLaneTime
{
    /**
     * @param  string  $key  Unique across sources, e.g. "jolpica:123" or "openf1:456"
     * @param  int  $lap  The lap the car came in on
     * @param  string  $source  jolpica or openf1
     * @param  array<string, mixed>  $row  The stop as evidence
     */
    public function __construct(
        public string $key,
        public int $entryId,
        public int $lap,
        public int $laneMillis,
        public string $source,
        public array $row,
    ) {}
}
