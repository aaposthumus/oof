<?php

namespace App\Support\Races;

use App\Models\Driver;
use Carbon\CarbonInterface;

/**
 * The name the public pages give a driver: the nickname in use on the date
 * (drafts included for now, while the pages are hidden before launch), else
 * his latest one. A driver without a nickname yet shows as his number
 * ("No. 31"), never his real name. The one place to change that rule.
 */
class PublicNickname
{
    public static function for(Driver $driver, ?CarbonInterface $date = null, ?int $number = null): string
    {
        $nickname = ($date === null ? null : $driver->nicknameOn($date)) ?? $driver->currentNickname();

        if ($nickname !== null) {
            return $nickname->nickname;
        }

        $number ??= $driver->numberIn($date?->year);

        return $number === null ? 'No nickname yet' : "No. {$number}";
    }

    public static function hasNickname(Driver $driver): bool
    {
        return $driver->currentNickname() !== null;
    }
}
