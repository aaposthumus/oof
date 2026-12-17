<?php

namespace App\Support\StampBook;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\RecipientType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Support\Races\Earner;
use App\Support\Races\SeasonAwardDetail;
use App\Support\Races\TrackTime;
use Illuminate\Support\Collection;

/**
 * One stamp type's fixed spot in a season's Stamp Book: the stamp (or its
 * lock), every time it was earned that season, and who owns it.
 */
class BookSpot
{
    public const int OWNERS_SHOWN = 3;

    /**
     * @var Collection<int, array{award: AchievementAward, earner: Earner, place: string}>|null
     */
    private ?Collection $earnings = null;

    /**
     * @var Collection<int, array{earner: Earner, times: int, rank: int}>|null
     */
    private ?Collection $owners = null;

    /**
     * @param  array<string, mixed>  $stamp  StampView::ofAchievement()
     * @param  Collection<int, AchievementAward>  $awards  The season's publishable awards of it, oldest first
     */
    public function __construct(
        public readonly Achievement $achievement,
        public readonly AchievementShelf $section,
        public readonly ?AchievementTier $tier,
        public readonly bool $locked,
        public readonly array $stamp,
        public readonly Collection $awards,
    ) {}

    public function count(): int
    {
        return $this->awards->count();
    }

    /**
     * How often the driver earned it this season (his own awards, not his team's).
     */
    public function countFor(int $driverId): int
    {
        return $this->awards
            ->filter(fn (AchievementAward $award): bool => $award->recipient_type === RecipientType::Driver && $award->driver_id === $driverId)
            ->count();
    }

    /**
     * Every time it was earned, oldest first, with who earned it.
     *
     * @return Collection<int, array{award: AchievementAward, earner: Earner, place: string}>
     */
    public function earnings(): Collection
    {
        return $this->earnings ??= $this->awards->map(fn (AchievementAward $award): array => [
            'award' => $award,
            'earner' => Earner::of($award),
            'place' => $award->round === null ? SeasonAwardDetail::for($award) : TrackTime::place($award->round),
        ])->values();
    }

    /**
     * Each owner once, most earned first, then whoever earned it first.
     *
     * @return Collection<int, array{earner: Earner, times: int, rank: int}>
     */
    public function owners(): Collection
    {
        if ($this->owners !== null) {
            return $this->owners;
        }

        $owners = $this->awards
            ->groupBy(fn (AchievementAward $award): string => $award->recipient_type->value.':'.($award->driver_id ?? $award->team_id ?? ''))
            ->map(fn (Collection $awards): array => ['earner' => Earner::of($awards->first()), 'times' => $awards->count()])
            ->values()
            ->sortBy([fn (array $a, array $b): int => $b['times'] <=> $a['times']])
            ->values();

        return $this->owners = $owners->map(fn (array $owner): array => [
            ...$owner,
            'rank' => 1 + $owners->filter(fn (array $other): bool => $other['times'] > $owner['times'])->count(),
        ]);
    }

    /**
     * @return Collection<int, array{earner: Earner, times: int, rank: int}>
     */
    public function shownOwners(): Collection
    {
        return $this->owners()->take(self::OWNERS_SHOWN);
    }

    public function hiddenOwnerCount(): int
    {
        return max(0, $this->owners()->count() - self::OWNERS_SHOWN);
    }

    /**
     * Who the owners are, for "Earned 8 times by 5 drivers": drivers or
     * teams when all of one kind, else null (the Safety Car, or a mix).
     */
    public function ownerNoun(): ?string
    {
        $kinds = $this->awards->map(fn (AchievementAward $award): string => $award->recipient_type->value)->unique();
        $count = $this->owners()->count();

        return match ($kinds->count() === 1 ? $kinds->first() : null) {
            RecipientType::Driver->value => $count.' '.str('driver')->plural($count),
            RecipientType::Team->value => $count.' '.str('team')->plural($count),
            default => null,
        };
    }
}
