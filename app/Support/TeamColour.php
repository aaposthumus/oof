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
