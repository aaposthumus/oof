<?php

namespace App\Support\Races;

use App\Models\AchievementAward;

/**
 * What a season award (an Oofie, or the Safety Car's Frequent Flyer) was
 * for, as a visitor reads it in a stamp's earnings: the season and the
 * award's own detail, "2025 · Usual Suspect ×5". Details that name a real
 * driver leave him out: the public pages show nicknames only.
 */
class SeasonAwardDetail
{
    public static function for(AchievementAward $award): string
    {
        $text = self::text($award);
        $year = $award->season?->year;

        return implode(' · ', array_filter([$year === null ? null : (string) $year, $text === '' ? null : $text]));
    }

    private static function text(AchievementAward $award): string
    {
        $detail = trim((string) $award->detail);

        $text = match ($award->achievement?->key) {
            'oofscore_champion' => preg_replace('/^(\d+(?:\.\d+)?) points$/', '$1 OOFscore points', $detail),
            'rarest_award' => self::rarest($award, $detail),
            'slow_food' => preg_match('/^\+?(\S+) · [^,]+, (.+)$/', $detail, $match) === 1 ? "{$match[2]} · {$match[1]} lost in one stop" : $detail,
            'always_the_bridesmaid' => preg_replace('/^P(\d+) · (\d+(?:\.\d+)?) points$/', 'P$1 in the championship with $2 points, no podium', $detail),
            'like_a_metronome' => preg_replace('/^at the flag in all /', 'saw the flag in all ', $detail),
            'best_in_show' => preg_replace('/^(\d+) races? lapped$/', 'lapped in $1 Grands Prix', $detail),
            'frequent_flyer' => preg_replace('/^(\d+) deployments?$/', '$1 Safety Car deployments', $detail),
            default => $detail,
        };

        return ucfirst((string) $text);
    }

    /**
     * "Clipped Wings, earned only once all season".
     */
    private static function rarest(AchievementAward $award, string $detail): string
    {
        $row = collect($award->evidence['rows'] ?? [])->firstWhere('achievement', $detail);
        $times = isset($row['count']) ? (int) $row['count'] : null;

        return match (true) {
            $detail === '' || $times === null => $detail,
            $times === 1 => "{$detail}, earned only once all season",
            default => "{$detail}, earned {$times} times all season",
        };
    }
}
