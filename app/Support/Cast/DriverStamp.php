<?php

namespace App\Support\Cast;

use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Support\Races\SeasonAwardDetail;
use App\Support\Races\StampEarning;
use App\Support\Races\TrackTime;
use Illuminate\Support\Collection;

/**
 * One stamp type a driver earned in a season: every award of it, the stamp
 * as <x-stamp> shows it, and the overlay listing when and where he earned it.
 */
class DriverStamp
{
    /**
     * @param  Collection<int, AchievementAward>  $awards  Oldest first
     * @param  array<string, mixed>  $stamp  StampView::of()
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly Collection $awards,
        public readonly array $stamp,
        public readonly bool $isNew,
    ) {}

    public function count(): int
    {
        return $this->awards->count();
    }

    public function templateId(): string
    {
        return 'stamp-'.$this->achievement->key;
    }

    public function firstEarnedAt(): string
    {
        $first = $this->awards->first();

        return ($first->occurred_on?->format('Y-m-d') ?? '9999-12-31').'#'.str_pad((string) $first->id, 10, '0', STR_PAD_LEFT);
    }

    /**
     * When and where each one was earned, oldest first: "Monaco · Race ·
     * 25 May", with the lap or corner when known; a season award says what
     * it was for, "2025 · Usual Suspect ×5", newest season first and the
     * highest count first within a season.
     *
     * @return Collection<int, array{when: string, where: string|null}>
     */
    public function earnings(): Collection
    {
        $awards = $this->awards->every(fn (AchievementAward $award): bool => $award->round === null)
            ? SeasonAwardDetail::sort($this->awards)
            : $this->awards;

        return $awards->map(function (AchievementAward $award): array {
            if ($award->round === null) {
                return ['when' => SeasonAwardDetail::for($award), 'where' => null];
            }

            $parts = array_filter([
                TrackTime::place($award->round),
                $award->raceSession?->type->label(),
                $award->occurred_on?->format('j F'),
            ]);

            return ['when' => implode(' · ', $parts), 'where' => StampEarning::where($award->evidence ?? [])];
        })->values();
    }
}
