<?php

namespace App\Enums;

/**
 * The leaderboard's sort tabs. Whatever the sort, the position shown is
 * the OOFscore position.
 */
enum LeaderboardSort: string
{
    case OofScore = 'oofscore';
    case Stamps = 'stamps';
    case Glorious = 'glorious';
    case Oofs = 'oofs';

    public function label(): string
    {
        return match ($this) {
            self::OofScore => 'OOFscore',
            self::Stamps => 'Stamps',
            self::Glorious => 'Glorious',
            self::Oofs => 'Oofs',
        };
    }

    /**
     * The sort a ?sort= value asks for; the OOFscore for anything else.
     */
    public static function fromQuery(mixed $value): self
    {
        return is_string($value) ? (self::tryFrom($value) ?? self::OofScore) : self::OofScore;
    }
}
