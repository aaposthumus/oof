<?php

namespace App\Support;

use App\Models\OpenF1SessionDriver;
use App\Models\SeasonTeam;
use Illuminate\Support\Facades\DB;

/**
 * Team colours per team per season. The default is OpenF1's team colour for
 * that season (the one most of its cars carried; on a tie the latest),
 * softened by one muting rule to fit the paper palette. A colour set by hand
 * in the CMS (season_teams.colour_override) takes precedence, as it is.
 * Rings and bars use forPage(), which keeps them visible on the cream page.
 */
class TeamColour
{
    /**
     * The muting rule: this share of the saturation is kept, and the
     * lightness goes up by this much (of 1).
     */
    public const float SATURATION_KEPT = 0.82;

    public const float LIGHTER_BY = 0.05;

    /**
     * The site's cream page background, and the contrast against it a ring
     * or bar needs (WCAG 2 contrast ratio for graphics).
     */
    public const string PAGE_BACKGROUND = '#F6F1E6';

    public const float MIN_CONTRAST = 3.0;

    /**
     * Below this contrast against the page a team colour counts as
     * near-white, and its second colour takes over.
     */
    public const float NEAR_WHITE_CONTRAST = 1.5;

    public const string RULE_TEAM = 'team';

    public const string RULE_SECOND = 'second';

    public const string RULE_SECOND_DARKENED = 'second_darkened';

    public const string RULE_DARKENED = 'darkened';

    /**
     * The colour of a team's rings and bars on the cream page:
     *
     * 1. the team colour, if it has at least 3:1 contrast against the page;
     * 2. a near-white team colour (under 1.5:1) with a second colour: the
     *    second colour, darkened just enough to reach 3:1 if it is short;
     * 3. otherwise the team colour itself, darkened just enough to reach
     *    3:1 (hue and saturation kept), so papaya stays papaya.
     *
     * Text colours do not go through this.
     *
     * @return array{colour: string, rule: string, contrast: float} Contrast of the colour used
     */
    public static function forPage(string $colour, ?string $second = null): array
    {
        if (self::contrast($colour) >= self::MIN_CONTRAST) {
            return self::used($colour, self::RULE_TEAM);
        }

        if ($second !== null && self::contrast($colour) < self::NEAR_WHITE_CONTRAST) {
            return self::contrast($second) >= self::MIN_CONTRAST
                ? self::used($second, self::RULE_SECOND)
                : self::used(self::darkenTo($second, self::MIN_CONTRAST), self::RULE_SECOND_DARKENED);
        }

        return self::used(self::darkenTo($colour, self::MIN_CONTRAST), self::RULE_DARKENED);
    }

    /**
     * @return array{colour: string, rule: string, contrast: float}
     */
    private static function used(string $colour, string $rule): array
    {
        return ['colour' => $colour, 'rule' => $rule, 'contrast' => self::contrast($colour)];
    }

    /**
     * WCAG 2 contrast ratio of a colour against the page (or another colour).
     */
    public static function contrast(string $colour, string $against = self::PAGE_BACKGROUND): float
    {
        $lighter = max(self::luminance($colour), self::luminance($against));
        $darker = min(self::luminance($colour), self::luminance($against));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * The colour with its lightness lowered just enough to reach the
     * contrast (hue and saturation kept), to within a hundredth of a step.
     */
    public static function darkenTo(string $colour, float $contrast): string
    {
        [$hue, $saturation, $lightness] = self::toHsl($colour);
        $low = 0.0;
        $high = $lightness;

        for ($step = 0; $step < 24; $step++) {
            $middle = ($low + $high) / 2;

            if (self::contrast(self::fromHsl($hue, $saturation, $middle)) >= $contrast) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }

        // Rounding to whole RGB values can land a hair under: step down until it holds.
        $result = self::fromHsl($hue, $saturation, $low);

        while (self::contrast($result) < $contrast && $low > 0) {
            $low = max(0.0, $low - 0.002);
            $result = self::fromHsl($hue, $saturation, $low);
        }

        return $result;
    }

    private static function luminance(string $colour): float
    {
        [$red, $green, $blue] = array_map(function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($colour, '#'), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * Soften a colour: slightly less saturation, a touch lighter.
     */
    public static function mute(string $hex): string
    {
        [$hue, $saturation, $lightness] = self::toHsl($hex);

        return self::fromHsl($hue, $saturation * self::SATURATION_KEPT, min(0.92, $lightness + self::LIGHTER_BY));
    }

    /**
     * Store each season team's OpenF1 colour (season_teams.openf1_colour)
     * from the cars OpenF1 recorded for it.
     *
     * @param  list<int>|null  $seasonTeamIds  Only these season teams; null for all
     */
    public static function syncFromOpenF1(?array $seasonTeamIds = null): void
    {
        $rows = OpenF1SessionDriver::query()
            ->join('race_sessions', 'race_sessions.id', '=', 'openf1_session_drivers.race_session_id')
            ->whereNotNull('openf1_session_drivers.season_team_id')
            ->whereNotNull('openf1_session_drivers.team_colour')
            ->when($seasonTeamIds !== null, fn ($query) => $query->whereIn('openf1_session_drivers.season_team_id', $seasonTeamIds))
            ->groupBy('openf1_session_drivers.season_team_id', DB::raw('upper(openf1_session_drivers.team_colour)'))
            ->select([
                'openf1_session_drivers.season_team_id',
                DB::raw('upper(openf1_session_drivers.team_colour) as colour'),
                DB::raw('count(*) as cars'),
                DB::raw('max(race_sessions.scheduled_date) as latest'),
            ])
            ->get();

        $rows->groupBy('season_team_id')->each(function ($colours, int $seasonTeamId): void {
            $colour = $colours->sortBy([['cars', 'desc'], ['latest', 'desc']])->first()->colour;

            if (preg_match('/^[0-9A-F]{6}$/', $colour) === 1) {
                SeasonTeam::query()->whereKey($seasonTeamId)->update(['openf1_colour' => '#'.$colour]);
            }
        });
    }

    /**
     * @return array{float, float, float} Hue (0-360), saturation and lightness (0-1)
     */
    private static function toHsl(string $hex): array
    {
        [$red, $green, $blue] = array_map(fn (string $pair): float => hexdec($pair) / 255, str_split(ltrim($hex, '#'), 2));
        $max = max($red, $green, $blue);
        $min = min($red, $green, $blue);
        $lightness = ($max + $min) / 2;
        $delta = $max - $min;

        if ($delta == 0.0) {
            return [0.0, 0.0, $lightness];
        }

        $saturation = $delta / (1 - abs(2 * $lightness - 1));
        $hue = match ($max) {
            $red => 60 * fmod(($green - $blue) / $delta, 6),
            $green => 60 * (($blue - $red) / $delta + 2),
            default => 60 * (($red - $green) / $delta + 4),
        };

        return [$hue < 0 ? $hue + 360 : $hue, $saturation, $lightness];
    }

    private static function fromHsl(float $hue, float $saturation, float $lightness): string
    {
        $chroma = (1 - abs(2 * $lightness - 1)) * $saturation;
        $x = $chroma * (1 - abs(fmod($hue / 60, 2) - 1));
        $m = $lightness - $chroma / 2;

        [$red, $green, $blue] = match (true) {
            $hue < 60 => [$chroma, $x, 0],
            $hue < 120 => [$x, $chroma, 0],
            $hue < 180 => [0, $chroma, $x],
            $hue < 240 => [0, $x, $chroma],
            $hue < 300 => [$x, 0, $chroma],
            default => [$chroma, 0, $x],
        };

        return sprintf('#%02x%02x%02x', (int) round(($red + $m) * 255), (int) round(($green + $m) * 255), (int) round(($blue + $m) * 255));
    }
}
