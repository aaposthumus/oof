<?php

namespace App\Support\Races;

use App\Enums\WeekendGroup;
use App\Models\AchievementAward;

/**
 * One earning of a stamp on the race page: who, in which session, and the
 * lap or corner where the engine knows it.
 */
class StampEarning
{
    public function __construct(
        public readonly AchievementAward $award,
        public readonly Earner $earner,
        public readonly WeekendGroup $group,
        public readonly string $sessionLabel,
        public readonly ?string $where,
    ) {}

    public static function of(AchievementAward $award): self
    {
        return new self(
            $award,
            Earner::of($award),
            WeekendGroup::of($award->raceSession->type),
            $award->raceSession->type->label(),
            self::where($award->evidence ?? []),
        );
    }

    /**
     * "Lap 40", "Turn 4", "Lap 12 · Turn 1" from the award's evidence, or null.
     *
     * @param  array<string, mixed>  $evidence
     */
    public static function where(array $evidence): ?string
    {
        $lap = null;
        $turn = null;

        foreach ($evidence['messages'] ?? [] as $message) {
            $lap ??= isset($message['lap']) && is_numeric($message['lap']) ? (int) $message['lap'] : null;

            if ($turn === null && preg_match('/\bTURN\s+(\d+)/i', (string) ($message['message'] ?? ''), $match)) {
                $turn = (int) $match[1];
            }
        }

        foreach ($evidence['rows'] ?? [] as $row) {
            $lap ??= isset($row['lap']) && is_numeric($row['lap']) ? (int) $row['lap'] : null;
        }

        $parts = array_filter([$lap === null ? null : "Lap {$lap}", $turn === null ? null : "Turn {$turn}"]);

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
