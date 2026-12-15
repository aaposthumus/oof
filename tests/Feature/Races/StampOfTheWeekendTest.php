<?php

namespace Tests\Feature\Races;

use App\Enums\AchievementTier;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\Round;
use App\Support\Races\RoundStamps;
use App\Support\Races\StampOfTheWeekend;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class StampOfTheWeekendTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private Round $earlier;

    private Round $round;

    protected function setUp(): void
    {
        parent::setUp();

        $this->earlier = $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Australia');
        $this->round = $this->weekend(2027, 2, '2027-03-28', 'Chinese Grand Prix', 'China');
    }

    public function test_a_stamp_unlocked_for_the_first_time_beats_a_higher_tier(): void
    {
        $platinum = Achievement::factory()->create(['tier' => AchievementTier::Platinum]);
        $bronze = Achievement::factory()->create(['tier' => AchievementTier::Bronze]);
        $this->stampFor($platinum, $this->earlier);
        $this->stampFor($platinum, $this->round);
        $first = $this->stampFor($bronze, $this->round, SessionType::Practice1);

        $this->assertTrue($this->pick()->is($first));
    }

    public function test_otherwise_the_highest_tier_wins(): void
    {
        $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Silver]), $this->round);
        $gold = $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Gold]), $this->round, SessionType::Practice1);
        $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Bronze]), $this->round);

        $this->assertTrue($this->pick()->is($gold));
    }

    public function test_on_a_tier_tie_the_fewest_owners_this_season_win(): void
    {
        $common = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $rare = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $this->stampFor($common, $this->round);
        $this->stampFor($common, $this->round);
        $this->stampFor($common, $this->round);
        $rareAward = $this->stampFor($rare, $this->round, SessionType::Practice1);

        $this->assertTrue($this->pick()->is($rareAward));
    }

    public function test_one_driver_earning_a_stamp_twice_is_one_owner(): void
    {
        $twice = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $twoDrivers = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $driver = Driver::factory()->create();
        $winner = $this->stampFor($twice, $this->round, SessionType::Practice1, $driver);
        $this->stampFor($twice, $this->round, SessionType::Practice1, $driver);
        $this->stampFor($twoDrivers, $this->round);
        $this->stampFor($twoDrivers, $this->round);

        $this->assertTrue($this->pick()->is($winner));
    }

    public function test_then_the_race_beats_qualifying_beats_practice(): void
    {
        $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Gold]), $this->round, SessionType::Practice1);
        $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Gold]), $this->round, SessionType::Qualifying);
        $race = $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Gold]), $this->round, SessionType::Race);

        $this->assertTrue($this->pick()->is($race));
    }

    public function test_qualifying_beats_practice(): void
    {
        $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Silver]), $this->round, SessionType::Practice1);
        $qualifying = $this->stampFor(Achievement::factory()->create(['tier' => AchievementTier::Silver]), $this->round, SessionType::Qualifying);

        $this->assertTrue($this->pick()->is($qualifying));
    }

    public function test_later_rounds_do_not_change_the_pick(): void
    {
        $later = $this->weekend(2027, 3, '2027-04-11', 'Japanese Grand Prix', 'Japan');
        $a = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $b = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $pickA = $this->stampFor($a, $this->round, SessionType::Practice1);
        $this->stampFor($b, $this->round, SessionType::Practice1);
        $this->stampFor($b, $this->round, SessionType::Practice1);
        $this->stampFor($a, $later);
        $this->stampFor($a, $later);
        $this->stampFor($a, $later);

        $this->assertTrue($this->pick()->is($pickA));
    }

    public function test_a_round_without_stamps_has_no_stamp_of_the_weekend(): void
    {
        $this->assertNull($this->pick());
    }

    private function pick(): ?AchievementAward
    {
        return (new StampOfTheWeekend)->pick($this->round->fresh(), RoundStamps::seasonAwards($this->round->season));
    }
}
