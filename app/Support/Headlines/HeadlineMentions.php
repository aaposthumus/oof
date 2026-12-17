<?php

namespace App\Support\Headlines;

use App\Models\Achievement;
use App\Models\Circuit;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Models\Team;

/**
 * Finding known names in a text: every stamp, driver nickname, real driver
 * name, team and place the database knows, matched as whole words without
 * regard to case. The check uses it to catch a name that is not in a
 * headline's facts; the model uses it to keep track of the stamps a shown
 * headline names.
 */
final class HeadlineMentions
{
    /**
     * The stamps the text names.
     *
     * @return list<int>
     */
    public static function stampIds(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        return array_keys(array_filter(self::stamps(), fn (string $name): bool => self::contains($text, $name)));
    }

    /**
     * @return array<int, string> Achievement id => name
     */
    public static function stamps(): array
    {
        return once(fn (): array => Achievement::query()->pluck('name', 'id')->all());
    }

    /**
     * @return list<string>
     */
    public static function nicknames(): array
    {
        return once(fn (): array => DriverNickname::query()->distinct()->pluck('nickname')->filter()->values()->all());
    }

    /**
     * Real driver names, given and family, as far as they are not also a
     * nickname or a stamp name.
     *
     * @return list<string>
     */
    public static function realNames(): array
    {
        return once(fn (): array => Driver::query()->get(['given_name', 'family_name'])
            ->flatMap(fn (Driver $driver): array => [$driver->given_name, $driver->family_name, trim($driver->given_name.' '.$driver->family_name)])
            ->filter(fn (?string $name): bool => filled($name) && mb_strlen($name) > 2)
            ->unique()
            ->values()
            ->all());
    }

    /**
     * @return list<string>
     */
    public static function teams(): array
    {
        return once(fn (): array => Team::query()->pluck('name')->merge(SeasonTeam::query()->pluck('name'))->filter()->unique()->values()->all());
    }

    /**
     * @return list<string>
     */
    public static function places(): array
    {
        return once(fn (): array => Circuit::query()->get(['name', 'locality', 'country'])
            ->flatMap(fn (Circuit $circuit): array => [$circuit->name, $circuit->locality, $circuit->country])
            ->merge(Round::query()->pluck('short_name'))
            ->filter(fn (?string $place): bool => filled($place) && mb_strlen($place) > 2)
            ->unique()
            ->values()
            ->all());
    }

    /**
     * Those of the names that occur in the text.
     *
     * @param  iterable<string>  $names
     * @return list<string>
     */
    public static function found(string $text, iterable $names): array
    {
        $found = [];

        foreach ($names as $name) {
            if (self::contains($text, $name)) {
                $found[] = $name;
            }
        }

        return $found;
    }

    public static function contains(string $text, string $name): bool
    {
        $name = trim($name);

        return $name !== '' && preg_match('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', $text) === 1;
    }

    /**
     * @return list<string>
     */
    public static function words(string $text): array
    {
        preg_match_all("/[\p{L}\p{N}][\p{L}\p{N}'’-]*/u", $text, $matches);

        return $matches[0];
    }
}
