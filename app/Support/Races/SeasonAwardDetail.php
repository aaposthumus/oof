<?php

namespace App\Support\Races;

use App\Models\AchievementAward;
use Illuminate\Support\Collection;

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
        $text = self::detail($award);
        $year = $award->season?->year;

        return implode(' · ', array_filter([$year === null ? null : (string) $year, $text === '' ? null : $text]));
    }

    /**
     * The award's own detail without the season, for a page of that
     * season: "Usual Suspect ×5", "Canada sprint · 2:09.9 lost in one stop".
     */
    public static function detail(AchievementAward $award): string
    {
        return self::text($award);
    }

    /**
     * Order for a stamp's earnings when they are season awards: newest
     * season first, then within a season the highest count first ("Economy
     * Class ×9" above "Fine Dining ×4"), then by the detail's name.
     *
     * @param  Collection<int, AchievementAward>  $awards
     * @return Collection<int, AchievementAward>
     */
    public static function sort(Collection $awards): Collection
    {
        return $awards->sortBy([
            fn (AchievementAward $a, AchievementAward $b): int => ($b->season?->year ?? 0) <=> ($a->season?->year ?? 0),
            fn (AchievementAward $a, AchievementAward $b): int => (self::count($b) ?? 0) <=> (self::count($a) ?? 0),
            fn (AchievementAward $a, AchievementAward $b): int => strcasecmp(self::name($a), self::name($b)),
        ])->values();
    }

    /**
     * The count the award is for: "Fine Dining ×4" is 4, "10 wins" is 10.
     */
    private static function count(AchievementAward $award): ?int
    {
        $detail = (string) $award->detail;

        return match (true) {
            preg_match('/×(\d+)$/', $detail, $match) === 1 => (int) $match[1],
            preg_match('/^\+?(\d+)\b/', $detail, $match) === 1 => (int) $match[1],
            default => null,
        };
    }

    /**
     * The detail without its count: "Fine Dining ×4" is "Fine Dining".
     */
    private static function name(AchievementAward $award): string
    {
        return trim((string) preg_replace('/\s*×\d+$/', '', (string) $award->detail));
    }

    private static function text(AchievementAward $award): string
    {
        $detail = trim((string) $award->detail);

        $text = match ($award->achievement?->key) {
            'oofscore_champion' => preg_replace('/^(\d+(?:\.\d+)?) points$/', '$1 OOFscore points', $detail),
            'rarest_award' => self::rarest($award, $detail),
            'slow_food' => self::slowFood($detail),
            'always_the_bridesmaid' => preg_replace('/^P(\d+) · (\d+(?:\.\d+)?) points$/', 'P$1 in the championship with $2 points, no podium', $detail),
            'like_a_metronome' => preg_replace('/^at the flag in all /', 'saw the flag in all ', $detail),
            'best_in_show' => preg_replace('/^(\d+) races? lapped$/', 'lapped in $1 Grands Prix', $detail),
            'frequent_flyer' => preg_replace('/^(\d+) deployments?$/', '$1 Safety Car deployments', $detail),
            default => $detail,
        };

        return ucfirst((string) $text);
    }

    /**
     * "+26.4 s · Bearman, Emilia Romagna" is "Emilia Romagna · 26.4 s lost
     * in one stop": the driver's surname is left out, and a detail in any
     * other shape shows nothing rather than risk a real name.
     */
    private static function slowFood(string $detail): string
    {
        return preg_match('/^\+?(\d[\d:.]*(?: s)?) · [^,]+, (.+)$/u', $detail, $match) === 1 ? "{$match[2]} · {$match[1]} lost in one stop" : '';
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
