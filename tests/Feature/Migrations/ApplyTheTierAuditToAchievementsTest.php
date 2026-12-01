<?php

namespace Tests\Feature\Migrations;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\RaceSession;
use App\Models\Round;
use App\Models\Season;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ApplyTheTierAuditToAchievementsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_01_194327_apply_the_tier_audit_to_achievements.php');
    }

    private function row(string $key, AchievementTier $tier): Achievement
    {
        return Achievement::factory()->create(['key' => $key, 'shelf' => AchievementShelf::Oof, 'tier' => $tier]);
    }

    private function awardIn(Achievement $achievement, int $year): AchievementAward
    {
        $round = Round::factory()->for(Season::firstOrCreate(['year' => $year]))->create(['date' => "{$year}-05-05"]);

        return AchievementAward::factory()->create([
            'achievement_id' => $achievement->id,
            'race_session_id' => RaceSession::factory()->for($round)->create()->id,
        ]);
    }

    public function test_teachers_stare_becomes_bronze_and_bubble_burst_platinum_with_their_open_season_awards(): void
    {
        $teachersStare = $this->row('teachers_stare', AchievementTier::Silver);
        $bubbleBurst = $this->row('bubble_burst', AchievementTier::Gold);
        $stare = $this->awardIn($teachersStare, 2024);
        $burst = $this->awardIn($bubbleBurst, 2026);

        $this->migration()->up();

        $this->assertSame(AchievementTier::Bronze, $teachersStare->fresh()->tier);
        $this->assertSame(AchievementTier::Platinum, $bubbleBurst->fresh()->tier);
        $this->assertSame([AchievementTier::Bronze, 10], [$stare->fresh()->tier, $stare->fresh()->points]);
        $this->assertSame([AchievementTier::Platinum, 100], [$burst->fresh()->tier, $burst->fresh()->points]);
    }

    public function test_a_tier_the_cms_already_changed_is_left_alone_and_rolling_back_restores_them(): void
    {
        $teachersStare = $this->row('teachers_stare', AchievementTier::Gold);
        $bubbleBurst = $this->row('bubble_burst', AchievementTier::Gold);

        $this->migration()->up();
        $this->assertSame(AchievementTier::Gold, $teachersStare->fresh()->tier);

        $this->migration()->down();
        $this->assertSame(AchievementTier::Gold, $bubbleBurst->fresh()->tier);
    }
}
