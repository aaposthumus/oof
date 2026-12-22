<?php

namespace App\Support\Oofies;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Season;
use App\Support\Cast\CastDriver;
use App\Support\Races\RaceCalendar;
use App\Support\Races\SeasonAwardDetail;
use App\Support\Races\StampLocks;
use App\Support\Races\StampView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A season's Oofies, the awards decided once its final race is final: the
 * OOFscore Champion on top, then every other Oofie of the season as a
 * card, on the glory side and the OOF side (the achievement's side), in
 * catalogue order. Only publishable awards count. While the StampLocks
 * rule locks the OOFscore Champion, it is a locked card among the others.
 *
 * Until the season has a publishable Oofie, its Oofies are not awarded
 * yet and the page says they come after the final race.
 */
class OofiesSeason
{
    public const string CHAMPION = 'oofscore_champion';

    /**
     * @param  Collection<int, OofieCard>  $glory
     * @param  OofieCard|null  $champion  The OOFscore Champion, when won and not locked
     * @param  Collection<int, OofieCard>  $oof  Without an open OOFscore Champion
     */
    private function __construct(
        public readonly int $year,
        public readonly ?OofieCard $champion,
        public readonly Collection $glory,
        public readonly Collection $oof,
    ) {}

    public static function for(int $year, ?Season $season, StampLocks $locks, StampView $stampView): self
    {
        $awards = self::awards($season)->get()->groupBy('achievement_id');

        if ($awards->isEmpty()) {
            return new self($year, null, collect(), collect());
        }

        $cards = Achievement::query()
            ->where('shelf', AchievementShelf::Oofies)
            ->orderBy('id')
            ->get()
            ->filter(fn (Achievement $achievement): bool => $awards->has($achievement->id) || self::existsIn($achievement, $year))
            ->map(fn (Achievement $achievement): OofieCard => self::card($achievement, $awards->get($achievement->id, collect()), $year, $locks, $stampView))
            ->values();

        $champion = $cards->first(fn (OofieCard $card): bool => $card->key() === self::CHAMPION && ! $card->locked);
        $others = $cards->reject(fn (OofieCard $card): bool => $card === $champion);

        return new self(
            $year,
            $champion,
            $others->filter(fn (OofieCard $card): bool => $card->achievement->side === AchievementSide::Glory)->values(),
            $others->reject(fn (OofieCard $card): bool => $card->achievement->side === AchievementSide::Glory)->values(),
        );
    }

    /**
     * Whether the season's Oofies are out: it has a publishable Oofie.
     */
    public static function isAwardedIn(?Season $season): bool
    {
        return $season !== null && self::awards($season)->exists();
    }

    /**
     * /oofies for the current season, /oofies/{year} for the others.
     */
    public static function url(int $year): string
    {
        return $year === RaceCalendar::currentYear() ? route('oofies') : route('oofies.season', ['year' => $year]);
    }

    public function isAwarded(): bool
    {
        return $this->champion !== null || $this->glory->isNotEmpty() || $this->oof->isNotEmpty();
    }

    /**
     * The OOFscore Champion (every one of them on a tie) as the Cast plate
     * shows him, with what he won it with.
     *
     * @return Collection<int, array{driver: CastDriver, winner: OofieWinner}>
     */
    public function champions(): Collection
    {
        if ($this->champion === null) {
            return collect();
        }

        return $this->champion->winners
            ->filter(fn (OofieWinner $winner): bool => $winner->award->driver !== null)
            ->map(fn (OofieWinner $winner): array => [
                'driver' => CastDriver::of($winner->award->driver, $winner->award->seasonTeam, $winner->earner->number, $this->year),
                'winner' => $winner,
            ])
            ->values();
    }

    /**
     * The season's publishable Oofies, with what the cards show of them.
     *
     * @return Builder<AchievementAward>
     */
    private static function awards(?Season $season): Builder
    {
        return AchievementAward::query()
            ->publishable()
            ->where('season_id', $season->id ?? 0)
            ->where('shelf', AchievementShelf::Oofies)
            ->with(['achievement', 'season', 'driver.nicknames', 'driverEntry', 'seasonTeam', 'team'])
            ->orderBy('id');
    }

    /**
     * Whether the Oofie has a card in a season nobody won it in: enabled,
     * counting that season and with data that goes back that far.
     */
    private static function existsIn(Achievement $achievement, int $year): bool
    {
        return $achievement->is_enabled
            && $achievement->countsIn($year)
            && ($achievement->available_from === null || $achievement->available_from <= $year);
    }

    /**
     * @param  Collection<int, AchievementAward>  $awards
     */
    private static function card(Achievement $achievement, Collection $awards, int $year, StampLocks $locks, StampView $stampView): OofieCard
    {
        $locked = $awards->isEmpty() || $locks->isLocked($achievement->id, $year);

        return new OofieCard(
            $achievement,
            $stampView->ofAchievement($achievement, null, AchievementShelf::Oofies, $locked),
            SeasonAwardDetail::sort($awards)->map(fn (AchievementAward $award): OofieWinner => OofieWinner::of($award, $year))->values(),
            $locked,
        );
    }
}
