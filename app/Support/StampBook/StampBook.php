<?php

namespace App\Support\StampBook;

use App\Enums\AchievementShelf;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Season;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampOfTheWeekend;
use App\Support\Races\StampView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A season's Stamp Book: one fixed spot per stamp type that existed that
 * season, on the Glory pages, the OOF pages and the Safety Car's page at
 * the back, each grouped by tier (Platinum first).
 *
 * A stamp type exists in a season when it is enabled, its shelf counts
 * that season and its data goes back that far (available_from); a stamp
 * no longer enabled (retired) keeps its spot only in the seasons it was
 * earned. The Oofies are season awards with their own page, not here.
 *
 * Every season starts locked: a spot opens once the stamp is earned that
 * season, and in an archive season only once it is also unlocked in the
 * current season (the lock rule of the race pages, StampLocks).
 */
class StampBook
{
    /**
     * The sections, in the order of the book.
     */
    public const array SECTIONS = [AchievementShelf::Glory, AchievementShelf::Oof, AchievementShelf::SafetyCar];

    /**
     * @param  Collection<int, BookSpot>  $spots  In the order of the book
     */
    public function __construct(
        public readonly int $year,
        public readonly Collection $spots,
    ) {}

    public static function for(int $year, ?Season $season, StampLocks $locks, StampView $stampView): self
    {
        $awards = self::awards($season)->get()->groupBy('achievement_id');

        $spots = Achievement::query()
            ->where(fn ($query) => $query->whereIn('shelf', self::SECTIONS)->orWhereIn('id', $awards->keys()))
            ->orderBy('id')
            ->get()
            ->filter(fn (Achievement $achievement): bool => $awards->has($achievement->id) || self::existsIn($achievement, $year))
            ->map(fn (Achievement $achievement): BookSpot => self::spot($achievement, $awards->get($achievement->id, collect())->values(), $year, $locks, $stampView))
            ->sortBy([
                fn (BookSpot $a, BookSpot $b): int => array_search($a->section, self::SECTIONS, true) <=> array_search($b->section, self::SECTIONS, true),
                fn (BookSpot $a, BookSpot $b): int => StampOfTheWeekend::tierRank($b->tier) <=> StampOfTheWeekend::tierRank($a->tier),
                fn (BookSpot $a, BookSpot $b): int => $a->achievement->id <=> $b->achievement->id,
            ])
            ->values();

        return new self($year, $spots);
    }

    /**
     * One stamp type's spot in the season, for its overlay and its own
     * page; null when it has no spot in that season.
     */
    public static function spotOf(Achievement $achievement, int $year, ?Season $season, StampLocks $locks, StampView $stampView): ?BookSpot
    {
        $earned = self::awards($season)->where('achievement_id', $achievement->id)->get();

        if ($earned->isEmpty() && ! self::existsIn($achievement, $year)) {
            return null;
        }

        return self::spot($achievement, $earned, $year, $locks, $stampView);
    }

    /**
     * The season's publishable awards on the book's shelves, oldest first,
     * with what the spots and the overlay show of them.
     *
     * @return Builder<AchievementAward>
     */
    private static function awards(?Season $season): Builder
    {
        return AchievementAward::query()
            ->publishable()
            ->where('season_id', $season->id ?? 0)
            ->whereIn('shelf', self::SECTIONS)
            ->with(['achievement', 'season', 'round.season', 'round.circuit', 'driver.nicknames', 'driverEntry', 'seasonTeam', 'team'])
            ->orderBy('occurred_on')
            ->orderBy('id');
    }

    /**
     * @param  Collection<int, AchievementAward>  $earned
     */
    private static function spot(Achievement $achievement, Collection $earned, int $year, StampLocks $locks, StampView $stampView): BookSpot
    {
        $first = $earned->first();
        $section = $first->shelf ?? $achievement->shelf;
        $tier = $first === null ? $achievement->tier : $first->tier;
        $locked = $earned->isEmpty() || $locks->isLocked($achievement->id, $year);

        return new BookSpot($achievement, $section, $tier, $locked, $stampView->ofAchievement($achievement, $tier, $section, $locked), $earned);
    }

    /**
     * Whether the stamp type has a spot in the season without having been earned in it.
     */
    public static function existsIn(Achievement $achievement, int $year): bool
    {
        return $achievement->is_enabled
            && in_array($achievement->shelf, self::SECTIONS, true)
            && $achievement->countsIn($year)
            && ($achievement->available_from === null || $achievement->available_from <= $year);
    }

    /**
     * The address of a season's Stamp Book, with a driver picked or not.
     */
    public static function url(int $year, ?string $driverSlug = null): string
    {
        $query = $driverSlug === null ? [] : ['driver' => $driverSlug];

        return $year === RaceCalendar::currentYear()
            ? route('stamp-book', $query)
            : route('stamp-book.season', ['year' => $year, ...$query]);
    }

    /**
     * The address of one stamp's details in a season: its own page without
     * JavaScript, the overlay's content when fetched with the overlay header.
     */
    public static function stampUrl(int $year, string $key, ?string $driverSlug = null): string
    {
        return route('stamp-book.stamp', array_filter(['year' => $year, 'key' => $key, 'driver' => $driverSlug]));
    }

    /**
     * @return Collection<int, BookSpot>
     */
    public function spotsOf(?AchievementShelf $section = null): Collection
    {
        return $section === null ? $this->spots : $this->spots->filter(fn (BookSpot $spot): bool => $spot->section === $section)->values();
    }

    public function total(?AchievementShelf $section = null): int
    {
        return $this->spotsOf($section)->count();
    }

    public function unlocked(?AchievementShelf $section = null): int
    {
        return $this->spotsOf($section)->reject(fn (BookSpot $spot): bool => $spot->locked)->count();
    }

    /**
     * The pages, numbered from 1: each section starts on a new page.
     *
     * @return Collection<int, BookPage>
     */
    public function pages(int $spotsPerPage): Collection
    {
        $pages = collect();

        foreach (self::SECTIONS as $section) {
            $seenTiers = [];

            foreach ($this->spotsOf($section)->chunk(max(1, $spotsPerPage)) as $index => $chunk) {
                $groups = $chunk
                    ->groupBy(fn (BookSpot $spot): string => $spot->tier->value ?? 'none')
                    ->map(fn (Collection $spots, string $tier): array => [
                        'tier' => $spots->first()->tier,
                        'continued' => in_array($tier, $seenTiers, true),
                        'spots' => $spots->values(),
                    ])
                    ->values();

                $seenTiers = [...$seenTiers, ...$groups->map(fn (array $group): string => $group['tier']->value ?? 'none')->all()];
                $pages->push(new BookPage($pages->count() + 1, $section, $index === 0, $groups));
            }
        }

        return $pages;
    }
}
