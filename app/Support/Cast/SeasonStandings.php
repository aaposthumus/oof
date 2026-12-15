<?php

namespace App\Support\Cast;

use App\Models\OofscoreStanding;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Support\Collection;

/**
 * A season's OOFscore standings after its latest round with standings, and
 * after the round before, for positions, movement and points gained.
 */
class SeasonStandings
{
    /**
     * @param  Collection<int, OofscoreStanding>  $latest  Keyed by driver id
     * @param  Collection<int, OofscoreStanding>  $previous  Keyed by driver id
     */
    private function __construct(
        public readonly ?Round $latestRound,
        public readonly Collection $latest,
        public readonly Collection $previous,
    ) {}

    public static function for(Season $season): self
    {
        $rounds = Round::query()
            ->where('season_id', $season->id)
            ->whereIn('id', OofscoreStanding::query()->where('season_id', $season->id)->select('round_id'))
            ->orderByDesc('round_number')
            ->limit(2)
            ->get();

        $standingsOf = fn (?Round $round): Collection => $round === null
            ? collect()
            : OofscoreStanding::query()->where('round_id', $round->id)->get()->keyBy('driver_id');

        return new self($rounds->first(), $standingsOf($rounds->first()), $standingsOf($rounds->get(1)));
    }

    public function hasStarted(): bool
    {
        return $this->latestRound !== null;
    }

    public function position(int $driverId): ?int
    {
        return $this->latest->get($driverId)?->position;
    }

    public function previousPosition(int $driverId): ?int
    {
        return $this->previous->get($driverId)?->position;
    }

    public function points(int $driverId): float
    {
        return (float) ($this->latest->get($driverId)?->points ?? 0);
    }

    /**
     * Points gained in the latest round.
     */
    public function gained(int $driverId): float
    {
        return round($this->points($driverId) - (float) ($this->previous->get($driverId)?->points ?? 0), 2);
    }

    /**
     * The drivers in standings order.
     *
     * @return Collection<int, int> Driver ids
     */
    public function order(): Collection
    {
        return $this->latest->sortBy('position')->keys()->values();
    }

    public function leader(): ?int
    {
        return $this->order()->first();
    }
}
