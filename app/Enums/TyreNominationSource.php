<?php

namespace App\Enums;

/**
 * Where a round's Pirelli tyre nomination came from, from the lowest
 * precedence to the highest: a nomination never replaces one of a higher
 * precedence, so nothing overwrites an entry made by hand.
 */
enum TyreNominationSource: string
{
    case Dataset = 'dataset';
    case Fia = 'fia';
    case Pirelli = 'pirelli';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Dataset => 'Open dataset',
            self::Fia => 'FIA Pirelli preview',
            self::Pirelli => 'Pirelli announcement',
            self::Manual => 'Entered by hand',
        };
    }

    /**
     * Whether it was stored without anyone checking it: the open dataset and
     * the FIA reader. A Pirelli announcement is stored once confirmed.
     */
    public function isAutomatic(): bool
    {
        return in_array($this, [self::Dataset, self::Fia], true);
    }

    /**
     * A nomination may replace one of the same or a lower precedence.
     */
    public function precedence(): int
    {
        return match ($this) {
            self::Dataset => 1,
            self::Fia => 2,
            self::Pirelli => 3,
            self::Manual => 4,
        };
    }
}
