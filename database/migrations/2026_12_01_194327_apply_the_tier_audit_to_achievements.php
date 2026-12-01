<?php

use App\Enums\AchievementTier;
use App\Models\Achievement;
use Illuminate\Database\Migrations\Migration;

/**
 * The owner's tier audit of 1 December 2026, by the frequency rule (awards
 * per race weekend, 2023 to 2026: 1 or more Bronze, 0.25 or more Silver,
 * 0.05 or more Gold, below that Platinum), for achievement rows that
 * already exist (a new row takes its tier from the catalogue; the sync
 * leaves the tier, an editorial field, to the CMS):
 *
 * - Teacher's Stare is Bronze (1.2 per weekend), only while still Silver.
 * - Bubble Burst is Platinum (0.011 per weekend), only while still Gold.
 *
 * Saved through the model, so the awards of the open seasons take the new
 * tier and points and their OOFscore is rebuilt (Achievement::booted()).
 * The season awards that read the OOFscore or the tiers (OOFscore Champion,
 * Most Collected, Rarest Award) follow when the seasons are run again.
 */
return new class extends Migration
{
    /**
     * Key => [tier before, tier after].
     *
     * @var array<string, array{0: AchievementTier, 1: AchievementTier}>
     */
    private const CHANGES = [
        'teachers_stare' => [AchievementTier::Silver, AchievementTier::Bronze],
        'bubble_burst' => [AchievementTier::Gold, AchievementTier::Platinum],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::CHANGES as $key => [$before, $after]) {
            $this->retier($key, $before, $after);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::CHANGES as $key => [$before, $after]) {
            $this->retier($key, $after, $before);
        }
    }

    private function retier(string $key, AchievementTier $from, AchievementTier $to): void
    {
        Achievement::query()->where('key', $key)->where('tier', $from)->get()
            ->each(fn (Achievement $achievement) => $achievement->update(['tier' => $to]));
    }
};
