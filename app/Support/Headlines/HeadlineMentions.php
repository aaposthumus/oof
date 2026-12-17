<?php

namespace App\Support\Headlines;

use App\Models\Achievement;
use App\Models\Circuit;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Models\Team;
use App\Models\TeamLineage;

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
     * Short, sponsor and former team names the data does not hold.
     */
    private const array TEAM_NAMES_NOT_IN_THE_DATA = [
        'Red Bull Racing', 'Oracle Red Bull Racing', 'Racing Bulls', 'Visa Cash App RB', 'VCARB', 'RB',
        'Scuderia Ferrari', 'Mercedes-AMG', 'Mercedes AMG', 'Aston Martin Aramco', 'Alpine', 'BWT Alpine',
        'Haas', 'MoneyGram Haas', 'Williams Racing', 'McLaren F1', 'Kick Sauber', 'Stake', 'Stake F1',
        'Audi F1', 'Cadillac', 'Alfa Romeo Racing', 'Scuderia AlphaTauri', 'Scuderia Toro Rosso',
        'Racing Point', 'Force India', 'Sahara Force India', 'Lotus Renault', 'Renault F1', 'Manor', 'Marussia',
    ];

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
     * Every real team name: the lasting names, every season name and every
     * fixed lineage name in our data, each also without "F1 Team", "F1" or
     * "Racing" (Haas F1 Team → Haas), plus the short and sponsor names the
     * data does not hold. Pun names are not among them.
     *
     * @return list<string>
     */
    public static function teams(): array
    {
        return once(fn (): array => Team::query()->pluck('name')
            ->merge(SeasonTeam::query()->distinct()->pluck('name'))
            ->merge(TeamLineage::query()->whereNotNull('team_name')->distinct()->pluck('team_name'))
            ->flatMap(fn (string $name): array => [$name, trim(preg_replace('/\s+(F1 Team|F1|Racing|Team)$/u', '', $name))])
            ->merge(self::TEAM_NAMES_NOT_IN_THE_DATA)
            ->filter(fn (?string $name): bool => filled($name) && mb_strlen($name) > 1)
            ->unique()
            ->values()
            ->all());
    }

    /**
     * Team pun names, the only team names a headline may use.
     *
     * @return array<int, string> Team id => pun name
     */
    public static function teamPunNames(): array
    {
        return once(fn (): array => Team::query()->whereNotNull('pun_name')->where('pun_name', '!=', '')->pluck('pun_name', 'id')->all());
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

    /**
     * Those of the names written in the text as a name: an all-capitals name
     * (BRM) exactly so, any other with a capital first letter, so the verb
     * "stuck" does not count as the surname Stuck.
     *
     * @param  iterable<string>  $names
     * @return list<string>
     */
    public static function foundAsNames(string $text, iterable $names): array
    {
        $found = [];

        foreach ($names as $name) {
            $name = trim($name);

            if ($name === '' || preg_match_all('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', $text, $matches) === 0) {
                continue;
            }

            $allCapitals = mb_strtoupper($name) === $name;

            foreach ($matches[0] as $match) {
                if ($allCapitals ? $match === $name : preg_match('/^\p{Lu}/u', $match) === 1) {
                    $found[] = $name;

                    break;
                }
            }
        }

        return $found;
    }

    /**
     * The text with these names blanked out (whole words, any case), so a
     * name the facts allow does not count as a name it contains: the place
     * Autódromo Hermanos Rodríguez is not the driver Rodríguez.
     *
     * @param  iterable<string>  $names
     */
    public static function without(string $text, iterable $names): string
    {
        $names = collect($names)->filter(fn (?string $name): bool => filled($name))->sortByDesc(fn (string $name): int => mb_strlen($name));

        foreach ($names as $name) {
            $text = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote(trim($name), '/').'(?![\p{L}\p{N}])/iu', ' · ', $text);
        }

        return $text;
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
