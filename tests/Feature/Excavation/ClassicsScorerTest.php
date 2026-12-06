<?php

namespace Tests\Feature\Excavation;

use App\Enums\AchievementTier;
use App\Enums\ClassicStatus;
use App\Enums\MomentCandidateStatus;
use App\Enums\SessionType;
use App\Excavation\Classics\ClassicsScorer;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\ClassicRace;
use App\Models\Driver;
use App\Models\MomentCandidate;
use App\Models\MomentSensitivity;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ClassicsScorerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-06 12:00');
    }

    private function round(int $year, string $name = 'British Grand Prix'): Round
    {
        return Round::factory()->for(Season::firstOrCreate(['year' => $year]))->create(['name' => $name, 'date' => "{$year}-07-10"]);
    }

    private function candidate(Round $round, float $comparableScore, MomentCandidateStatus $status = MomentCandidateStatus::New, string $type = 'fewest_starters'): MomentCandidate
    {
        return MomentCandidate::factory()->create(['round_id' => $round->id, 'type' => $type, 'comparable_score' => $comparableScore, 'status' => $status]);
    }

    private function raceSession(Round $round): RaceSession
    {
        return RaceSession::query()->firstOrCreate(['round_id' => $round->id, 'type' => SessionType::Race]);
    }

    private function award(Round $round, Achievement $achievement): AchievementAward
    {
        return AchievementAward::factory()->create([
            'race_session_id' => $this->raceSession($round)->id,
            'achievement_id' => $achievement->id,
        ]);
    }

    private function classic(Round $round): ClassicRace
    {
        return ClassicRace::query()->where('round_id', $round->id)->sole();
    }

    public function test_each_next_candidate_is_worth_half_the_one_before(): void
    {
        $this->assertSame(140.0, ClassicsScorer::candidateStrength([40, 100, 60]));
        $this->assertSame(0.0, ClassicsScorer::candidateStrength([]));
    }

    public function test_an_award_is_worth_its_tier_weight_times_its_rarity(): void
    {
        $this->assertEqualsWithDelta(log(100), ClassicsScorer::awardValue(AchievementTier::Bronze, 1, 100), 1e-9);
        $this->assertEqualsWithDelta(4 * log(100), ClassicsScorer::awardValue(AchievementTier::Platinum, 1, 100), 1e-9);
        $this->assertEqualsWithDelta(2 * log(100), ClassicsScorer::awardValue(null, 1, 100), 1e-9);
        $this->assertSame(0.0, ClassicsScorer::awardValue(AchievementTier::Gold, 100, 100), 'An achievement every award has tells nothing');
    }

    public function test_the_score_combines_the_candidate_and_award_percentiles_six_to_four(): void
    {
        $this->assertSame(64.0, ClassicsScorer::combine(100, 10));
        $this->assertSame(40.0, ClassicsScorer::combine(0, 100));
    }

    public function test_races_with_better_candidates_score_higher_and_rejected_or_blocked_candidates_do_not_count(): void
    {
        $great = $this->round(1976, 'Japanese Grand Prix');
        $good = $this->round(1984, 'Monaco Grand Prix');
        $rejectedOnly = $this->round(1990, 'Hungarian Grand Prix');
        $empty = $this->round(1995, 'Pacific Grand Prix');

        $this->candidate($great, 90);
        $this->candidate($great, 40, type: 'closest_finish');
        $this->candidate($good, 80);
        $this->candidate($rejectedOnly, 100, MomentCandidateStatus::Rejected);
        $this->candidate($rejectedOnly, 100, MomentCandidateStatus::Blocked, 'closest_finish');

        $this->assertSame(4, app(ClassicsScorer::class)->rebuild());

        $this->assertSame('100.00', $this->classic($great)->candidate_score);
        $this->assertSame(2, $this->classic($great)->candidate_count);
        $this->assertGreaterThan((float) $this->classic($good)->candidate_score, (float) $this->classic($great)->candidate_score);
        $this->assertSame('0.00', $this->classic($rejectedOnly)->candidate_score);
        $this->assertSame(0, $this->classic($rejectedOnly)->candidate_count);
        $this->assertSame('0.00', $this->classic($empty)->candidate_score);
        $this->assertSame('60.00', $this->classic($great)->score, 'No awards anywhere: 0.6 × 100');
    }

    public function test_rare_and_higher_tier_awards_score_higher_than_common_ones_and_are_counted_by_tier(): void
    {
        $common = Achievement::factory()->create(['tier' => AchievementTier::Bronze]);
        $rare = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $commonRace = $this->round(1960);
        $rareRace = $this->round(1961);
        $bareRace = $this->round(1962);

        foreach (range(1, 3) as $session) {
            $this->award($commonRace, $common);
        }

        $this->award($rareRace, $rare);
        $this->award($rareRace, $common);

        AchievementAward::factory()->pending()->create([
            'race_session_id' => $this->raceSession($bareRace)->id,
            'achievement_id' => $rare->id,
        ]);

        app(ClassicsScorer::class)->rebuild();

        $this->assertSame('100.00', $this->classic($rareRace)->award_score);
        $this->assertGreaterThan((float) $this->classic($commonRace)->award_score, (float) $this->classic($rareRace)->award_score);
        $this->assertSame('0.00', $this->classic($bareRace)->award_score, 'A pending award does not count');
        $this->assertSame(1, $this->classic($rareRace)->gold_awards);
        $this->assertSame(1, $this->classic($rareRace)->bronze_awards);
        $this->assertSame(3, $this->classic($commonRace)->bronze_awards);
        $this->assertSame(0, $this->classic($bareRace)->awardCount());
        $this->assertSame('1 Gold · 1 Bronze', $this->classic($rareRace)->tierSummary());
    }

    public function test_races_of_the_current_year_are_not_scored(): void
    {
        $this->round(2025);
        $current = $this->round(2026);

        $this->assertSame(1, app(ClassicsScorer::class)->rebuild());
        $this->assertNull($current->classicRace);
    }

    public function test_scoring_again_keeps_picked_and_used_races(): void
    {
        $round = $this->round(1976);
        $this->candidate($round, 50);
        $picked = ClassicRace::factory()->used()->create(['round_id' => $round->id, 'score' => 1, 'used_on' => '2026-01-12']);

        app(ClassicsScorer::class)->rebuild();

        $picked->refresh();
        $this->assertSame(ClassicStatus::Used, $picked->status);
        $this->assertSame('2026-01-12', $picked->used_on->toDateString());
        $this->assertSame('60.00', $picked->score);
    }

    public function test_only_races_before_this_year_not_excluded_and_not_on_a_sensitive_weekend_are_eligible(): void
    {
        $plain = ClassicRace::factory()->for($this->round(1976))->create();
        $excluded = ClassicRace::factory()->for($this->round(1977))->create();
        $excluded->round->update(['is_excluded_from_classics' => true]);
        $sensitive = ClassicRace::factory()->for($this->round(1978))->create();
        MomentSensitivity::factory()->minor()->create(['round_id' => $sensitive->round_id]);
        $blockedDriver = ClassicRace::factory()->for($this->round(1979))->create();
        MomentSensitivity::factory()->blocked()->create(['round_id' => $blockedDriver->round_id, 'driver_id' => Driver::factory()]);
        $proposal = ClassicRace::factory()->for($this->round(1980))->create();
        MomentSensitivity::factory()->proposal()->create(['round_id' => $proposal->round_id]);
        $dismissed = ClassicRace::factory()->for($this->round(1981))->create();
        MomentSensitivity::factory()->proposal()->create(['round_id' => $dismissed->round_id])->dismiss();
        $currentYear = ClassicRace::factory()->for($this->round(2026))->create();

        $this->assertEqualsCanonicalizing(
            [$plain->id, $dismissed->id],
            ClassicRace::query()->eligible()->pluck('id')->all(),
        );

        $this->assertNull($plain->exclusionReason());
        $this->assertSame('Excluded from Classics by hand.', $excluded->exclusionReason());
        $this->assertSame('Its weekend is sensitive.', $sensitive->exclusionReason());
        $this->assertSame('Its season is of the current year.', $currentYear->exclusionReason());
    }
}
