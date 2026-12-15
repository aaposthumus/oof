<?php

namespace App\Support\Races;

use App\Enums\WeekendGroup;
use App\Enums\WeekendState;
use Carbon\CarbonImmutable;

/**
 * The facts line under the race name, built from the data only and filled
 * in as sessions finish: "13 stamps, 7 drivers." then "No stamps in
 * practice, 3 in qualifying and 10 in the race. Captain Anchor earned the
 * stamp of the weekend."
 */
class RaceFacts
{
    /**
     * Null until the first session group has ended.
     */
    public static function headline(Weekend $weekend, RoundStamps $stamps, CarbonImmutable $now): ?string
    {
        if (self::endedGroups($weekend, $now) === []) {
            return null;
        }

        $count = $stamps->count();

        if ($count === 0) {
            return $weekend->state($now) === WeekendState::Finished ? 'No stamps this weekend.' : 'No stamps so far.';
        }

        $drivers = $stamps->driverCount();

        return self::plural($count, 'stamp').($drivers > 0 ? ', '.self::plural($drivers, 'driver') : '').'.';
    }

    public static function sentence(Weekend $weekend, RoundStamps $stamps, CarbonImmutable $now, ?string $stampOfTheWeekendEarner = null): ?string
    {
        $parts = [];

        foreach (self::endedGroups($weekend, $now) as $index => $group) {
            $count = $stamps->countIn($group);
            $parts[] = match (true) {
                $index === 0 && $count === 0 => 'No stamps '.$group->inPhrase(),
                $index === 0 => self::plural($count, 'stamp').' '.$group->inPhrase(),
                $count === 0 => 'none '.$group->inPhrase(),
                default => "{$count} ".$group->inPhrase(),
            };
        }

        if ($parts === []) {
            return null;
        }

        $last = array_pop($parts);
        $sentence = ($parts === [] ? $last : implode(', ', $parts).' and '.$last).'.';

        return $stampOfTheWeekendEarner === null ? $sentence : "{$sentence} {$stampOfTheWeekendEarner} earned the stamp of the weekend.";
    }

    /**
     * @return list<WeekendGroup>
     */
    private static function endedGroups(Weekend $weekend, CarbonImmutable $now): array
    {
        return array_values(array_filter($weekend->groups(), fn (WeekendGroup $group): bool => $weekend->groupHasEnded($group, $now)));
    }

    private static function plural(int $count, string $noun): string
    {
        return $count.' '.($count === 1 ? $noun : $noun.'s');
    }
}
