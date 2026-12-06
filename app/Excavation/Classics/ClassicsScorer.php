<?php

namespace App\Excavation\Classics;

use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Enums\MomentCandidateStatus;
use App\Excavation\Support\PercentileRank;
use App\Models\AchievementAward;
use App\Models\ClassicRace;
use App\Models\MomentCandidate;
use App\Models\Round;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The Classics score of every race of a season before the current year,
 * 0 to 100: how much a race has to tell, from two halves.
 *
 * Candidates: the comparable scores of its new and accepted candidates
 * (rejected and blocked ones do not count), best first, each worth half the
 * one before: c1 + c2/2 + c3/4 + ... One great story beats many small ones,
 * and a second and third story still add.
 *
 * Awards: each final award of the round (any session, or the weekend) is
 * worth its tier weight (Bronze 1, Silver 2, Gold 3, Platinum 4, without a
 * tier 2) times its rarity, ln(N / n): N the final awards of every round in
 * every year, n those of its achievement. A one-off stamp counts for about
 * ten, the stamp handed out every weekend for about one.
 *
 * Each half becomes the race's percentile rank among all races scored (best
 * 100; a race with nothing in a half gets 0 there), the scale the candidates'
 * comparable score uses, and the score is 0.6 × candidates + 0.4 × awards.
 * Candidates weigh more: they are stories someone can tell; the awards are
 * what the post shows beside them.
 */
class ClassicsScorer
{
    public const CANDIDATE_WEIGHT = 0.6;

    public const AWARD_WEIGHT = 0.4;

    /**
     * What each next candidate is worth compared with the one before.
     */
    public const CANDIDATE_DECAY = 0.5;

    public const UNTIERED_WEIGHT = 2.0;

    /**
     * Score every race of a season before the current year again, keeping
     * picked and used statuses.
     *
     * @return int Number of races scored
     */
    public function rebuild(): int
    {
        $rounds = Round::query()->whereHas('season', fn (Builder $season) => $season->where('year', '<', now()->year))->pluck('id');

        if ($rounds->isEmpty()) {
            return 0;
        }

        $candidateStrengths = $this->candidateStrengths();
        $awardCounts = $this->awardCounts();
        $awardStrengths = $awardCounts->map(fn (Collection $rows) => $this->awardStrength($rows));

        $candidateRaw = $rounds->mapWithKeys(fn (int $id) => [$id => $candidateStrengths[$id]['strength'] ?? 0.0])->all();
        $awardRaw = $rounds->mapWithKeys(fn (int $id) => [$id => $awardStrengths[$id] ?? 0.0])->all();
        $candidatePercentiles = self::percentiles($candidateRaw);
        $awardPercentiles = self::percentiles($awardRaw);
        $now = now();

        $rows = $rounds->map(function (int $id) use ($candidatePercentiles, $awardPercentiles, $candidateStrengths, $awardCounts, $now): array {
            $tiers = ($awardCounts[$id] ?? collect())->groupBy(fn (object $row) => $row->tier ?? 'untiered')->map(fn (Collection $rows) => (int) $rows->sum('awards'));

            return [
                'round_id' => $id,
                'score' => self::combine($candidatePercentiles[$id], $awardPercentiles[$id]),
                'candidate_score' => $candidatePercentiles[$id],
                'award_score' => $awardPercentiles[$id],
                'candidate_count' => $candidateStrengths[$id]['count'] ?? 0,
                'bronze_awards' => $tiers[AchievementTier::Bronze->value] ?? 0,
                'silver_awards' => $tiers[AchievementTier::Silver->value] ?? 0,
                'gold_awards' => $tiers[AchievementTier::Gold->value] ?? 0,
                'platinum_awards' => $tiers[AchievementTier::Platinum->value] ?? 0,
                'untiered_awards' => $tiers['untiered'] ?? 0,
                'scored_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        foreach ($rows->chunk(500) as $chunk) {
            ClassicRace::query()->upsert($chunk->values()->all(), ['round_id'], [
                'score', 'candidate_score', 'award_score', 'candidate_count',
                'bronze_awards', 'silver_awards', 'gold_awards', 'platinum_awards', 'untiered_awards',
                'scored_at', 'updated_at',
            ]);
        }

        return $rows->count();
    }

    /**
     * The Classics score from the two percentiles, two decimals.
     */
    public static function combine(float $candidatePercentile, float $awardPercentile): float
    {
        return round(self::CANDIDATE_WEIGHT * $candidatePercentile + self::AWARD_WEIGHT * $awardPercentile, 2);
    }

    /**
     * The candidate half before ranking: best first, each next one worth half.
     *
     * @param  iterable<float>  $comparableScores
     */
    public static function candidateStrength(iterable $comparableScores): float
    {
        $scores = collect($comparableScores)->map(fn ($score) => (float) $score)->sortDesc()->values();

        return round($scores->reduce(fn (float $sum, float $score, int $index) => $sum + $score * self::CANDIDATE_DECAY ** $index, 0.0), 4);
    }

    /**
     * What one award adds to the award half before ranking.
     */
    public static function awardValue(?AchievementTier $tier, int $achievementAwards, int $allAwards): float
    {
        if ($achievementAwards <= 0 || $allAwards <= 0) {
            return 0.0;
        }

        $weight = match ($tier) {
            AchievementTier::Bronze => 1.0,
            AchievementTier::Silver => 2.0,
            AchievementTier::Gold => 3.0,
            AchievementTier::Platinum => 4.0,
            null => self::UNTIERED_WEIGHT,
        };

        return $weight * log($allAwards / $achievementAwards);
    }

    /**
     * Percentile ranks (see PercentileRank), with 0 for a race that has
     * nothing: ties share the higher rank, which would otherwise lift every
     * empty race to the rank of the last of them.
     *
     * @param  array<int, float>  $raw
     * @return array<int, float>
     */
    public static function percentiles(array $raw): array
    {
        $ranks = PercentileRank::of($raw);

        foreach ($raw as $id => $value) {
            if ($value <= 0) {
                $ranks[$id] = 0.0;
            }
        }

        return $ranks;
    }

    /**
     * @return Collection<int, array{strength: float, count: int}> By round ID
     */
    private function candidateStrengths(): Collection
    {
        return MomentCandidate::query()
            ->whereIn('status', [MomentCandidateStatus::New, MomentCandidateStatus::Accepted])
            ->get(['round_id', 'comparable_score'])
            ->groupBy('round_id')
            ->map(fn (Collection $candidates) => [
                'strength' => self::candidateStrength($candidates->pluck('comparable_score')),
                'count' => $candidates->count(),
            ]);
    }

    /**
     * Final awards per round, achievement and tier, each row with its
     * achievement's final awards in every round and year (rarity).
     *
     * @return Collection<int, Collection<int, object{achievement_id: int, tier: string|null, awards: int, achievement_awards: int, all_awards: int}>> By round ID
     */
    private function awardCounts(): Collection
    {
        $finalRoundAwards = fn () => AchievementAward::query()->where('status', AwardStatus::Final)->whereNotNull('round_id');

        $perAchievement = $finalRoundAwards()->selectRaw('achievement_id, count(*) as awards')->groupBy('achievement_id')->pluck('awards', 'achievement_id');
        $all = (int) $perAchievement->sum();

        return $finalRoundAwards()
            ->selectRaw('round_id, achievement_id, tier, count(*) as awards')
            ->groupBy('round_id', 'achievement_id', 'tier')
            ->toBase()
            ->get()
            ->each(function (object $row) use ($perAchievement, $all): void {
                $row->awards = (int) $row->awards;
                $row->achievement_awards = (int) $perAchievement[$row->achievement_id];
                $row->all_awards = $all;
            })
            ->groupBy('round_id');
    }

    /**
     * @param  Collection<int, object{tier: string|null, awards: int, achievement_awards: int, all_awards: int}>  $rows
     */
    private function awardStrength(Collection $rows): float
    {
        return round($rows->sum(fn (object $row) => $row->awards * self::awardValue(
            $row->tier === null ? null : AchievementTier::from($row->tier),
            $row->achievement_awards,
            $row->all_awards,
        )), 4);
    }
}
