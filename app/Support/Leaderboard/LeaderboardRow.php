<?php

namespace App\Support\Leaderboard;

use App\Enums\LeaderboardSort;
use App\Support\Cast\CastDriver;

/**
 * One driver on a season's leaderboard: his OOFscore position (none while
 * he has no OOFscore yet), his move since the previous round, his OOFscore
 * and what he gained in the latest round, and his stamps of the season.
 */
class LeaderboardRow
{
    /**
     * @param  int|null  $change  Places gained (negative: lost) since the previous round; null without a previous round or a place in it
     */
    public function __construct(
        public readonly CastDriver $driver,
        public readonly ?int $position,
        public readonly ?int $change,
        public readonly bool $isNew,
        public readonly float $points,
        public readonly float $gained,
        public readonly int $glorious,
        public readonly int $oofs,
    ) {}

    public function stamps(): int
    {
        return $this->glorious + $this->oofs;
    }

    public function isRanked(): bool
    {
        return $this->position !== null;
    }

    /**
     * The row's value in a sort's column.
     */
    public function value(LeaderboardSort $sort): float
    {
        return match ($sort) {
            LeaderboardSort::OofScore => $this->points,
            LeaderboardSort::Stamps => $this->stamps(),
            LeaderboardSort::Glorious => $this->glorious,
            LeaderboardSort::Oofs => $this->oofs,
        };
    }

    /**
     * "351", "87.5": at most two decimals, none when whole.
     */
    public static function formatPoints(float $points): string
    {
        return rtrim(rtrim(number_format($points, 2, '.', ''), '0'), '.');
    }
}
