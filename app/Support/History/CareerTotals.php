<?php

namespace App\Support\History;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Enums\RecipientType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\Season;
use App\Models\SeasonDriver;
use App\Support\Cast\CastDriver;
use App\Support\Cast\SeasonStandings;
use App\Support\Oofies\OofiesSeason;
use App\Support\Oofies\OofieWinner;
use App\Support\Races\Earner;
use App\Support\Races\RaceCalendar;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use App\Support\StampBook\StampBook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Career totals over the seasons the site serves (from 2023), from
 * publishable awards only: the Hall of Fame and Shame's rankings, its
 * rarest OOF stamps, the OOFscore Champions and the best single season.
 *
 * An Oofie counts once per driver, per kind, per season: Most Collected
 * topped for five stamps in one season is one Most Collected. The Oofie
 * rankings are drivers only (Slow Food and Fastest Food go to teams).
 * A ranking keeps everyone tied on its last place.
 */
class CareerTotals
{
    public const int TOP = 10;

    /**
     * A stamp earned this often or less since the first season is rare.
     */
    public const int RARE_AT_MOST = 4;

    public function __construct(
        private readonly StampLocks $locks,
        private readonly StampView $stampView,
    ) {}

    /**
     * Drivers by glory-side Oofies.
     *
     * @return Collection<int, CareerRow>
     */
    public function gloryOofies(int $top = self::TOP): Collection
    {
        return $this->oofies(AchievementSide::Glory, $top);
    }

    /**
     * Drivers by glory stamps, every one of them.
     *
     * @return Collection<int, CareerRow>
     */
    public function gloryStamps(int $top = self::TOP): Collection
    {
        return $this->stamps(AchievementShelf::Glory, $top);
    }

    /**
     * Drivers by OOF-side Oofies.
     *
     * @return Collection<int, CareerRow>
     */
    public function oofOofies(int $top = self::TOP): Collection
    {
        return $this->oofies(AchievementSide::Oof, $top);
    }

    /**
     * Drivers by OOF stamps, every one of them.
     *
     * @return Collection<int, CareerRow>
     */
    public function oofStamps(int $top = self::TOP): Collection
    {
        return $this->stamps(AchievementShelf::Oof, $top);
    }

    /**
     * The OOF stamps earned at least once and at most $atMost times since
     * the first season, rarest first, with their holders.
     *
     * @return Collection<int, RareStamp>
     */
    public function rarestOofStamps(int $atMost = self::RARE_AT_MOST): Collection
    {
        return $this->rarestStamps(AchievementShelf::Oof, $atMost);
    }

    /**
     * The glory stamps earned at least once and at most $atMost times since
     * the first season, rarest first, with their holders.
     *
     * @return Collection<int, RareStamp>
     */
    public function rarestGloryStamps(int $atMost = self::RARE_AT_MOST): Collection
    {
        return $this->rarestStamps(AchievementShelf::Glory, $atMost);
    }

    /**
     * The OOFscore Champion of every season that has one, newest first:
     * its winners (all of them on a tie), or a lock while StampLocks locks
     * the Oofie in that season.
     *
     * @return Collection<int, array{year: int, locked: bool, winners: Collection<int, OofieWinner>}>
     */
    public function champions(): Collection
    {
        return $this->awards()
            ->where('shelf', AchievementShelf::Oofies)
            ->whereHas('achievement', fn (Builder $achievement) => $achievement->where('key', OofiesSeason::CHAMPION))
            ->with(['achievement', 'season', 'driver.nicknames', 'driverEntry', 'seasonTeam'])
            ->orderBy('id')
            ->get()
            ->groupBy(fn (AchievementAward $award): int => $award->season->year)
            ->sortKeysDesc()
            ->map(fn (Collection $awards, int $year): array => [
                'year' => $year,
                'locked' => $this->locks->isLocked($awards->first()->achievement_id, $year),
                'winners' => $awards->map(fn (AchievementAward $award): OofieWinner => OofieWinner::of($award, $year))->values(),
            ])
            ->values();
    }

    /**
     * The highest season-final OOFscore, with every driver who reached it:
     * the OOFscore after the latest round of a season whose Oofies are out
     * (they come once its final race is final).
     *
     * @return Collection<int, array{driver: CastDriver, points: int, year: int}>
     */
    public function bestSeasons(): Collection
    {
        $finished = Season::query()
            ->whereBetween('year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()])
            ->whereIn('id', $this->awards()->where('shelf', AchievementShelf::Oofies)->select('season_id'))
            ->get();

        $finals = $finished->flatMap(function (Season $season): Collection {
            $latest = SeasonStandings::for($season)->latest;
            $best = $latest->max('points');

            return $latest
                ->filter(fn ($standing): bool => $best !== null && (int) $standing->points === (int) $best)
                ->map(fn ($standing): array => ['driver_id' => $standing->driver_id, 'points' => (int) $standing->points, 'year' => $season->year])
                ->values();
        });

        $record = $finals->max('points');

        if ($record === null) {
            return collect();
        }

        return $finals
            ->filter(fn (array $final): bool => $final['points'] === $record)
            ->map(fn (array $final): array => [...$final, 'driver' => $this->castDriver($final['driver_id'], $final['year'])])
            ->sortByDesc('year')
            ->values();
    }

    /**
     * @return Collection<int, RareStamp>
     */
    private function rarestStamps(AchievementShelf $shelf, int $atMost): Collection
    {
        $rare = $this->awards()
            ->where('shelf', $shelf)
            ->selectRaw('achievement_id, count(*) as total')
            ->groupBy('achievement_id')
            ->havingRaw('count(*) <= ?', [$atMost])
            ->toBase()
            ->pluck('total', 'achievement_id');

        if ($rare->isEmpty()) {
            return collect();
        }

        return $this->awards()
            ->where('shelf', $shelf)
            ->whereIn('achievement_id', $rare->keys())
            ->with(['achievement', 'season', 'round.season', 'driver.nicknames', 'driverEntry', 'seasonTeam', 'team'])
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get()
            ->groupBy('achievement_id')
            ->map(fn (Collection $awards): RareStamp => $this->rareStamp($awards))
            ->sortBy([
                fn (RareStamp $a, RareStamp $b): int => $a->count <=> $b->count,
                fn (RareStamp $a, RareStamp $b): int => $b->latestYear <=> $a->latestYear,
                fn (RareStamp $a, RareStamp $b): int => strcasecmp($a->achievement->name, $b->achievement->name),
            ])
            ->values();
    }

    /**
     * Drivers by their stamps of one shelf.
     *
     * @return Collection<int, CareerRow>
     */
    private function stamps(AchievementShelf $shelf, int $top): Collection
    {
        $counts = $this->awards()
            ->where('shelf', $shelf)
            ->where('recipient_type', RecipientType::Driver)
            ->whereNotNull('driver_id')
            ->selectRaw('driver_id, season_id, count(*) as total')
            ->groupBy('driver_id', 'season_id')
            ->toBase()
            ->get();

        return $this->ranking($counts, $top);
    }

    /**
     * @return Collection<int, CareerRow>
     */
    private function oofies(AchievementSide $side, int $top): Collection
    {
        $kinds = $this->awards()
            ->where('shelf', AchievementShelf::Oofies)
            ->where('recipient_type', RecipientType::Driver)
            ->whereNotNull('driver_id')
            ->whereHas('achievement', fn (Builder $achievement) => $achievement->where('side', $side))
            ->select(['driver_id', 'season_id', 'achievement_id'])
            ->distinct()
            ->toBase()
            ->get()
            ->groupBy(fn (object $row): string => $row->driver_id.':'.$row->season_id)
            ->map(fn (Collection $rows): object => (object) ['driver_id' => $rows->first()->driver_id, 'season_id' => $rows->first()->season_id, 'total' => $rows->count()])
            ->values();

        return $this->ranking($kinds, $top);
    }

    /**
     * The drivers by their total, most first, keeping everyone tied on the
     * last place; equal totals in alphabetical order.
     *
     * @param  Collection<int, object{driver_id: int, season_id: int, total: int}>  $counts  One row per driver and season
     * @return Collection<int, CareerRow>
     */
    private function ranking(Collection $counts, int $top): Collection
    {
        $years = Season::query()->whereIn('id', $counts->pluck('season_id')->unique()->values())->pluck('year', 'id');

        $drivers = $counts
            ->groupBy(fn (object $row): int => (int) $row->driver_id)
            ->map(fn (Collection $seasons, int $driverId): array => [
                'driver_id' => $driverId,
                'total' => (int) $seasons->sum('total'),
                'seasons' => $seasons->count(),
                'year' => (int) $seasons->map(fn (object $row): int => (int) $years[$row->season_id])->max(),
            ])
            ->values();

        $ranked = $drivers
            ->map(fn (array $row): array => [...$row, 'position' => 1 + $drivers->filter(fn (array $other): bool => $other['total'] > $row['total'])->count()])
            ->filter(fn (array $row): bool => $row['position'] <= $top);

        return $ranked
            ->map(fn (array $row): CareerRow => new CareerRow($this->castDriver($row['driver_id'], $row['year']), $row['position'], $row['total'], $row['seasons'], $this->latestTeamPunName($row['driver_id'])))
            ->sortBy([
                fn (CareerRow $a, CareerRow $b): int => $a->position <=> $b->position,
                fn (CareerRow $a, CareerRow $b): int => [$a->driver->hidden(), Str::lower(Str::ascii($a->driver->label()))] <=> [$b->driver->hidden(), Str::lower(Str::ascii($b->driver->label()))],
            ])
            ->values();
    }

    /**
     * A rare stamp with one holder entry per recipient and season, newest
     * season first, each linking to the stamp's Stamp Book page of that
     * season. The lock is the stamp's: StampLocks locks every archive
     * season of a stamp not yet earned in the current season.
     *
     * @param  Collection<int, AchievementAward>  $awards  Of one stamp, oldest first
     */
    private function rareStamp(Collection $awards): RareStamp
    {
        $latest = $awards->last();
        $achievement = $latest->achievement;
        $year = $latest->season->year;
        $locked = $this->locks->isLocked($achievement->id, $year);

        $holders = $awards
            ->groupBy(fn (AchievementAward $award): string => $award->season->year.':'.$award->recipient_type->value.':'.($award->driver_id ?? $award->team_id ?? ''))
            ->map(fn (Collection $earned): array => [
                'earner' => $this->holder($earned->last()),
                'year' => $earned->last()->season->year,
                'times' => $earned->count(),
                'url' => StampBook::stampUrl($earned->last()->season->year, $achievement->key),
            ])
            ->sort(fn (array $a, array $b): int => [$b['year'], $a['earner']->label] <=> [$a['year'], $b['earner']->label])
            ->values();

        return new RareStamp(
            $achievement,
            $this->stampView->ofAchievement($achievement, $latest->tier, $latest->shelf, $locked),
            $awards->count(),
            $year,
            $holders,
            $locked,
        );
    }

    /**
     * A rare stamp's holder, a driver with his team of that season (from
     * his seat where the award names none).
     */
    private function holder(AchievementAward $award): Earner
    {
        $earner = Earner::of($award);

        if ($award->driver_id === null || $earner->teamPunName !== null) {
            return $earner;
        }

        return $earner->withTeam($this->seat($award->driver_id, $award->season->year)?->seasonTeam);
    }

    /**
     * The driver as he showed in that season: its team colour and number.
     */
    private function castDriver(int $driverId, int $year): CastDriver
    {
        $driver = Driver::query()->with('nicknames')->findOrFail($driverId);
        $seat = $this->seat($driverId, $year);

        return CastDriver::of($driver, $seat?->seasonTeam, $seat->usual_number ?? $driver->numberIn($year), $year);
    }

    /**
     * The pun name of the driver's latest team in the seasons the site serves.
     */
    private function latestTeamPunName(int $driverId): ?string
    {
        $seat = SeasonDriver::query()
            ->where('driver_id', $driverId)
            ->join('seasons', 'seasons.id', '=', 'season_drivers.season_id')
            ->whereBetween('seasons.year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()])
            ->orderByDesc('seasons.year')
            ->orderByDesc('season_drivers.last_round_number')
            ->select('season_drivers.*')
            ->with('seasonTeam')
            ->first();

        return blank($seat?->seasonTeam?->pun_name) ? null : $seat->seasonTeam->pun_name;
    }

    /**
     * The driver's latest stint of a season.
     */
    private function seat(int $driverId, int $year): ?SeasonDriver
    {
        return SeasonDriver::query()
            ->where('driver_id', $driverId)
            ->whereHas('season', fn (Builder $season) => $season->where('year', $year))
            ->with('seasonTeam')
            ->orderByDesc('last_round_number')
            ->first();
    }

    /**
     * Publishable awards of the seasons the site serves.
     *
     * @return Builder<AchievementAward>
     */
    private function awards(): Builder
    {
        return AchievementAward::query()
            ->publishable()
            ->whereHas('season', fn (Builder $season) => $season->whereBetween('year', [RaceCalendar::firstYear(), RaceCalendar::currentYear()]));
    }
}
