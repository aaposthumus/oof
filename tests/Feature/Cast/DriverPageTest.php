<?php

namespace Tests\Feature\Cast;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Enums\AchievementTier;
use App\Enums\AwardScope;
use App\Enums\AwardStatus;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Driver;
use App\Models\Round;
use App\Support\Cast\TrophyCabinet;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class DriverPageTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private Driver $driver;

    /** @var list<Round> */
    private array $rounds;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible();
        $this->driver = $this->racer('Outlawson', $this->team(2027, 'rb'), 30);
        $this->rounds = [
            $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'),
            $this->weekend(2027, 2, '2027-03-14', 'Chinese Grand Prix', 'Shanghai'),
            $this->weekend(2027, 3, '2027-03-21', 'Bahrain Grand Prix', 'Bahrain'),
            $this->weekend(2027, 4, '2027-03-28', 'Japanese Grand Prix', 'Suzuka'),
        ];
        $this->travelTo('2027-03-16 12:00:00');
    }

    public function test_an_empty_cabinet_leaves_a_note(): void
    {
        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSee('shelf space available')
            ->assertDontSee('data-cabinet-section', false);
    }

    public function test_a_new_shelf_starts_when_the_last_one_is_full(): void
    {
        config(['cast.stands_per_shelf' => 6]);

        foreach (range(1, 7) as $index) {
            $this->stampFor(Achievement::factory()->create(), $this->rounds[0], driver: $this->driver);
        }

        $content = $this->get('/cast/outlawson')->assertOk()->getContent();
        $wide = $this->between($content, 'cabinet-shelves--wide', 'cabinet-shelves--narrow');

        $this->assertSame(2, substr_count($wide, 'data-cabinet-shelf'));
        $this->assertSame(7, substr_count($wide, 'data-cabinet-stand='));
        $this->assertSame([[1, 2, 3, 4, 5, 6], [7]], TrophyCabinet::shelves(collect(range(1, 7)), 6)->map->all()->all());
    }

    public function test_the_glory_shelf_appears_with_the_first_glory_stamp(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Gravel Gourmet']), $this->rounds[0], driver: $this->driver);

        $this->get('/cast/outlawson')
            ->assertSee('OOF cabinet · 1')
            ->assertDontSee('Glory shelf');

        $this->stampFor(Achievement::factory()->create(['name' => 'Podium Pal', 'shelf' => AchievementShelf::Glory]), $this->rounds[1], driver: $this->driver);

        $this->get('/cast/outlawson')
            ->assertSee('Glory shelf · 1')
            ->assertSeeInOrder(['Glory shelf · 1', 'Podium Pal', 'OOF cabinet · 1', 'Gravel Gourmet']);
    }

    public function test_one_stand_per_stamp_type_in_order_earned_or_by_tier(): void
    {
        $bronze = Achievement::factory()->create(['name' => 'Bronze Bump', 'tier' => AchievementTier::Bronze]);
        $gold = Achievement::factory()->create(['name' => 'Golden Gaffe', 'tier' => AchievementTier::Gold]);
        $this->stampFor($bronze, $this->rounds[0], driver: $this->driver);
        $this->stampFor($bronze, $this->rounds[1], driver: $this->driver);
        $this->stampFor($gold, $this->rounds[1], SessionType::Qualifying, $this->driver);

        $earned = $this->get('/cast/outlawson')->assertOk();
        $wide = $this->between($earned->getContent(), 'cabinet-shelves--wide', 'cabinet-shelves--narrow');
        $this->assertSame(2, substr_count($wide, 'data-cabinet-stand='));
        $this->assertMatchesRegularExpression('/Bronze Bump.*Golden Gaffe/s', $wide);
        $this->assertStringContainsString('×2', $wide);

        $byTier = $this->get('/cast/outlawson?sort=tier')->assertOk();
        $this->assertMatchesRegularExpression('/Golden Gaffe.*Bronze Bump/s', $this->between($byTier->getContent(), 'cabinet-shelves--wide', 'cabinet-shelves--narrow'));
    }

    public function test_stamps_from_the_latest_weekend_are_marked_new_and_the_overlay_tells_when_and_where(): void
    {
        $old = Achievement::factory()->create(['name' => 'Old News']);
        $fresh = Achievement::factory()->create(['name' => 'Hot Off The Press']);
        $this->stampFor($old, $this->rounds[0], driver: $this->driver);
        $this->stampFor($old, $this->rounds[0], SessionType::Qualifying, $this->driver);
        $this->stampFor($fresh, $this->rounds[1], driver: $this->driver);

        $content = $this->get('/cast/outlawson')->assertOk()->getContent();
        $wide = $this->between($content, 'cabinet-shelves--wide', 'cabinet-shelves--narrow');

        $this->assertSame(1, substr_count($wide, 'cabinet-stand__new'));
        $this->assertMatchesRegularExpression('/cabinet-stand__new">new<\/span>\s*<\/span>\s*<span class="cabinet-stand__foot"[^>]*><\/span>\s*<span class="cabinet-stand__label">Hot Off The Press/', $wide);
        $this->assertStringContainsString('Earned by Outlawson · 2×', strip_tags($content));
        $this->assertStringContainsString('Melbourne · Qualifying · 6 March', $content);
        $this->assertStringContainsString('Melbourne · Race · 7 March', $content);
    }

    public function test_a_season_award_tells_what_each_one_was_for_with_a_visitor_text(): void
    {
        $this->oofie('most_collected', 'Most Collected', AchievementSide::Oof, ['Fine Dining ×3', 'Usual Suspect ×5']);

        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSeeText('Earned by Outlawson · 2×')
            ->assertSeeInOrder(['2027 · Usual Suspect ×5', '2027 · Fine Dining ×3'], false)
            ->assertSee('Collected a stamp more often than any other driver in the season. Awarded once for every stamp he tops.', false)
            ->assertSee('stamp-badge--shelf-oofies">Oofie<', false)
            ->assertDontSee('Season award')
            ->assertDontSee('a tie is shared');
    }

    public function test_the_oofies_get_their_own_shelf_below_the_oof_cabinet_once_he_has_one(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Gravel Gourmet']), $this->rounds[0], driver: $this->driver);
        $this->stampFor(Achievement::factory()->create(['name' => 'Podium Pal', 'shelf' => AchievementShelf::Glory]), $this->rounds[0], driver: $this->driver);

        $this->get('/cast/outlawson')
            ->assertSee('OOF cabinet · 1')
            ->assertDontSee('The Oofies ·')
            ->assertDontSee('data-cabinet-section="oofies"', false);

        $this->oofie('most_collected', 'Most Collected', AchievementSide::Oof, ['Usual Suspect ×5', 'Fine Dining ×3']);
        $this->oofie('creature_of_habit', 'Creature of Habit', AchievementSide::Glory, ['4 wins']);

        $content = $this->get('/cast/outlawson')
            ->assertSeeInOrder(['Glory shelf · 1', 'Podium Pal', 'OOF cabinet · 1', 'Gravel Gourmet', 'The Oofies · 3', 'Most Collected', 'Creature of Habit'])
            ->getContent();

        $oofies = $this->between($content, 'data-cabinet-section="oofies"', 'cabinet-shelves--narrow');
        $this->assertSame(2, substr_count($oofies, 'data-cabinet-stand='));
        $this->assertStringContainsString('×2', $oofies);
    }

    /**
     * A season award of his, once per detail.
     *
     * @param  list<string>  $details
     */
    private function oofie(string $key, string $name, AchievementSide $side, array $details): void
    {
        $achievement = Achievement::factory()->create([
            'key' => $key, 'name' => $name, 'shelf' => AchievementShelf::Oofies, 'side' => $side,
            'scope' => AwardScope::Season, 'tier' => null, 'description' => "{$name}: the engine's rule (at least 2; a tie is shared).",
        ]);

        foreach ($details as $detail) {
            AchievementAward::factory()->create([
                'achievement_id' => $achievement->id, 'scope' => AwardScope::Season, 'season_id' => $this->rounds[0]->season_id,
                'context_key' => "season:{$this->rounds[0]->season_id}", 'race_session_id' => null, 'driver_id' => $this->driver->id,
                'detail' => $detail, 'status' => AwardStatus::Final,
            ]);
        }
    }

    public function test_see_whats_missing_links_to_the_stamp_book_for_this_driver(): void
    {
        $this->get('/cast/outlawson')->assertSee('/stamp-book?driver=outlawson', false);
    }

    public function test_the_timeline_has_a_row_per_round_with_a_thin_line_for_a_round_he_missed_and_one_strip_for_the_rest(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Wall Hugger']), $this->rounds[0], driver: $this->driver);

        $content = $this->get('/cast/outlawson')->assertOk()->getContent();

        $this->assertStringContainsString('data-timeline-round="1"', $content);
        $this->assertMatchesRegularExpression('/timeline-row--absent" data-timeline-round="2".*?didn\'t race/s', $content);
        $this->assertStringNotContainsString('data-timeline-round="3"', $content);
        $this->assertStringContainsString('2 rounds to come', $content);
        $this->assertStringContainsString('Next: round 3 · Bahrain · 21 March', $content);
        $this->assertMatchesRegularExpression('/data-timeline-round="1".*?Wall Hugger/s', $content);
    }

    public function test_the_score_cards_show_position_movement_and_points_gained(): void
    {
        $rival = $this->racer('Rival', $this->team(2027, 'rb'), 6);
        $this->oofscores($this->rounds[0], [$rival->id => 30, $this->driver->id => 20]);
        $this->oofscores($this->rounds[1], [$this->driver->id => 82, $rival->id => 40]);

        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSee('Driver · after round 2')
            ->assertSee('P1')
            ->assertSee('driver-score__move--up', false)
            ->assertSee('up from P2 last weekend')
            ->assertSee('82')
            ->assertSee('+62 in Shanghai')
            ->assertDontSee('Rb</', false);
    }

    public function test_before_round_1_he_starts_on_zero_without_a_position_or_arrow(): void
    {
        $this->travelTo('2027-02-01 12:00:00');

        $this->get('/cast/outlawson')
            ->assertOk()
            ->assertSee('starts on zero')
            ->assertSee('before round 1')
            ->assertDontSee('driver-score__move', false)
            ->assertSee('4 rounds to come');
    }

    public function test_archive_seasons_lock_stamps_not_yet_earned_this_season(): void
    {
        $this->seat($this->driver, $this->team(2026, 'rb'), 30);
        $archive = $this->weekend(2026, 1, '2026-03-08', 'Australian Grand Prix', 'Melbourne');
        $this->stampFor(Achievement::factory()->create(['name' => 'Secret Stamp']), $archive, driver: $this->driver);

        $this->get('/cast/outlawson/2026')
            ->assertOk()
            ->assertSee('Locked until it')
            ->assertDontSee('Secret Stamp');
    }

    private function between(string $content, string $from, string $to): string
    {
        $start = strpos($content, $from);
        $end = strpos($content, $to, $start === false ? 0 : $start + 1);

        return $start === false ? '' : substr($content, $start, ($end === false ? strlen($content) : $end) - $start);
    }
}
