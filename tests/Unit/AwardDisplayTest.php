<?php

namespace Tests\Unit;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Models\AchievementAward;
use PHPUnit\Framework\TestCase;

/**
 * The display rule: Bronze OOF stamps are small icons, and only a Silver or
 * higher OOF stamp or a glory stamp earns a driver a full slide.
 */
class AwardDisplayTest extends TestCase
{
    private function award(AchievementShelf $shelf, AchievementTier $tier): AchievementAward
    {
        return new AchievementAward(['shelf' => $shelf, 'tier' => $tier]);
    }

    public function test_a_bronze_oof_stamp_is_an_icon(): void
    {
        $this->assertTrue($this->award(AchievementShelf::Oof, AchievementTier::Bronze)->displaysAsIcon());
    }

    public function test_a_silver_oof_stamp_is_full_size(): void
    {
        $this->assertFalse($this->award(AchievementShelf::Oof, AchievementTier::Silver)->displaysAsIcon());
    }

    public function test_solid_bronze_on_the_glory_shelf_is_full_size(): void
    {
        $this->assertFalse($this->award(AchievementShelf::Glory, AchievementTier::Bronze)->displaysAsIcon());
    }

    public function test_the_safety_car_shelf_is_unchanged(): void
    {
        $this->assertFalse($this->award(AchievementShelf::SafetyCar, AchievementTier::Bronze)->displaysAsIcon());
    }

    public function test_three_bronze_oof_stamps_earn_no_full_slide(): void
    {
        $bronze = fn () => $this->award(AchievementShelf::Oof, AchievementTier::Bronze);

        $this->assertFalse(AchievementAward::earnFullSlide([$bronze(), $bronze(), $bronze()]));
    }

    public function test_a_silver_oof_stamp_or_a_glory_stamp_earns_a_full_slide(): void
    {
        $bronze = $this->award(AchievementShelf::Oof, AchievementTier::Bronze);

        $this->assertTrue(AchievementAward::earnFullSlide([$bronze, $this->award(AchievementShelf::Oof, AchievementTier::Silver)]));
        $this->assertTrue(AchievementAward::earnFullSlide([$bronze, $this->award(AchievementShelf::Glory, AchievementTier::Bronze)]));
    }

    public function test_a_retiered_stamp_follows_its_tier(): void
    {
        $award = $this->award(AchievementShelf::Oof, AchievementTier::Bronze);
        $this->assertTrue($award->displaysAsIcon());

        $award->tier = AchievementTier::Silver;
        $this->assertFalse($award->displaysAsIcon());
    }
}
