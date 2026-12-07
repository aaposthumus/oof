<?php

namespace Tests\Feature\Achievements;

use App\Enums\AwardScope;
use App\Enums\AwardStatus;
use App\Enums\SessionType;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\OofscoreStanding;
use App\Models\RaceSession;
use App\Models\Season;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

/**
 * A live season's finale, as the hourly run (oof:achievements --changed
 * --stale) sees it: the season awards appear by themselves once the final
 * race is final, and exactly once.
 */
class SeasonFinaleTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    /**
     * @var list<Driver>
     */
    private array $drivers;

    protected function setUp(): void
    {
        parent::setUp();

        // Before the fixtures are stamped, so the hourly runs never see them as newer than the run.
        Date::setTestNow('2026-11-01 12:00:00');
        $this->catalogue();
        $this->drivers = Driver::factory()->count(3)->create()->all();
    }

    /**
     * A race at 13:00 UTC: it ends at 16:00 by the schedule and is final 24 hours later.
     * Car 1 wins, car 2 finishes a lap down, and a Safety Car comes out.
     */
    private function race(int $roundNumber, string $date): RaceSession
    {
        $round = $this->round(2026, $roundNumber, ['date' => $date, 'time' => '13:00:00']);
        $race = RaceSession::factory()->for($round)->create(['type' => SessionType::Race, 'scheduled_date' => $date, 'scheduled_time' => '13:00:00']);
        $this->resultFor($this->car($race, 1, null, $this->drivers[0]), ['position' => 1, 'position_text' => '1', 'status' => 'Finished']);
        $this->resultFor($this->car($race, 2, null, $this->drivers[1]), ['position' => 2, 'position_text' => '2', 'status' => '+1 Lap']);
        $this->resultFor($this->car($race, 3, null, $this->drivers[2]), ['position' => 3, 'position_text' => '3', 'status' => 'Finished']);
        $this->message($race, 'SAFETY CAR DEPLOYED', ['lap_number' => 5]);

        return $race;
    }

    private function hourlyRun(string $at, string $expected): void
    {
        Date::setTestNow($at);

        $this->artisan('oof:achievements', ['--changed' => true, '--stale' => true])
            ->expectsOutputToContain($expected)
            ->assertSuccessful();
    }

    /**
     * @return array<string, int> Season awards per achievement key
     */
    private function seasonAwards(): array
    {
        return AchievementAward::query()
            ->with('achievement')
            ->where('scope', AwardScope::Season)
            ->get()
            ->countBy(fn (AchievementAward $award) => $award->achievement->key)
            ->sortKeys()
            ->all();
    }

    public function test_the_season_awards_appear_by_themselves_once_the_final_race_is_final_and_only_once(): void
    {
        $this->race(1, '2026-11-22');
        $this->race(2, '2026-11-29');
        $finalRace = $this->race(3, '2026-12-06');

        // Before the final weekend: two rounds decided, the season is not.
        $this->hourlyRun('2026-12-01 18:50:00', '2 sessions, 2 weekends, 0 seasons');
        $this->assertSame([], $this->seasonAwards());

        // Sunday evening: the final race is decided, its awards wait for the stewards.
        $this->hourlyRun('2026-12-06 16:50:00', '0 seasons');
        $this->assertNotNull($finalRace->fresh()->achievements_checked_at);
        $this->assertSame(AwardStatus::Pending, $this->lappedDogOf($finalRace)->status);
        $this->assertSame([], $this->seasonAwards());

        // Monday, an hour before the 24-hour wait is over: still nothing.
        $this->hourlyRun('2026-12-07 15:50:00', '0 sessions, 0 weekends, 0 seasons');
        $this->assertSame([], $this->seasonAwards());

        // The first hourly run after it: the race turns final and the season is decided.
        $this->hourlyRun('2026-12-07 16:50:00', '1 sessions, 1 weekends, 1 seasons');
        $this->assertSame(AwardStatus::Final, $this->lappedDogOf($finalRace)->status);
        $decided = $this->seasonAwards();
        $this->assertSame(1, $decided['frequent_flyer'] ?? null);
        $this->assertSame(1, $decided['oofscore_champion'] ?? null);
        $leader = OofscoreStanding::query()->where('round_id', $finalRace->round_id)->where('position', 1)->sole();
        $this->assertSame($leader->driver_id, AchievementAward::query()->whereRelation('achievement', 'key', 'oofscore_champion')->sole()->driver_id);
        $this->assertSame('3 deployments', AchievementAward::query()->whereRelation('achievement', 'key', 'frequent_flyer')->sole()->detail);

        // The next hourly run has nothing left to decide, and a forced run of the whole season duplicates nothing.
        $this->hourlyRun('2026-12-07 17:50:00', '0 sessions, 0 weekends, 0 seasons');
        $this->artisan('oof:achievements', ['--season' => [2026]])
            ->expectsOutputToContain('3 sessions, 3 weekends, 1 seasons')
            ->assertSuccessful();

        $this->assertSame($decided, $this->seasonAwards());
        $this->assertSame(0, AchievementAward::query()
            ->selectRaw('count(*) as total')
            ->groupBy('context_key', 'achievement_id', 'instance_key')
            ->havingRaw('count(*) > 1')
            ->get()
            ->count());
        $this->assertSame("season:{$this->season()->id}", AchievementAward::query()->where('scope', AwardScope::Season)->value('context_key'));
    }

    private function lappedDogOf(RaceSession $race): AchievementAward
    {
        return AchievementAward::query()->where('race_session_id', $race->id)->whereRelation('achievement', 'key', 'lapped_dog')->sole();
    }

    private function season(): Season
    {
        return Season::query()->where('year', 2026)->sole();
    }
}
