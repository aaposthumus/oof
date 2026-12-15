<?php

namespace App\Support\Races;

use App\Models\Driver;
use Carbon\CarbonInterface;

/**
 * The name the public pages give a driver: the nickname in use on the date
 * (drafts included for now, while the pages are hidden before launch), or
 * else their full name. The one place to change that rule.
 */
class PublicNickname
{
    public static function for(Driver $driver, ?CarbonInterface $date = null): string
    {
        return $driver->nicknameOn($date)?->nickname ?? trim("{$driver->given_name} {$driver->family_name}");
    }
}
