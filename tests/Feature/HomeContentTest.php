<?php

namespace Tests\Feature;

use App\Enums\AchievementTier;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\Round;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private Round $melbourne;

    private Round $shanghai;

    private SeasonTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        config(['oof.site_live' => false]);
        $this->team = $this->team(2027, 'rb', '#2c3a66');
        $this->melbourne = $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Melbourne');
        $this->shanghai = $this->weekend(2027, 2, '2027-03-28', 'Chinese Grand Prix', 'Shanghai');
    }

    public function test_before_round_1_the_top_is_the_preview_of_round_1_without_stamps_and_the_board_before_round_1(): void
    {
        $this->racer('Anchor', $this->team, 7);
        $this->travelTo('2027-03-01 12:00:00');

        $response = $this->home();

        $response->assertSee('data-home-top="preview"', false);
        $response->assertSee('Melbourne');
        $response->assertSee('Round 1 · 12–14 March 2027 · lights out');
        $response->assertSee('Lights out in');
        $response->assertSee('datetime="2027-03-14T13:00:00Z"', false);
        $response->assertDontSee('data-home-stamps', false);
        $response->assertDontSee('Stamp of the weekend');
        $response->assertSee('Before round 1');
        $response->assertDontSee('aria-label="Podium"', false);
        $response->assertSee('data-leaderboard-row', false);
    }

    public function test_after_the_race_the_top_is_its_outcome_with_facts_and_the_stamp_of_the_weekend(): void
    {
        $driver = $this->racer('GoldRush', $this->team, 1);
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper', 'tier' => AchievementTier::Bronze]), $this->melbourne, SessionType::Qualifying);
        $this->stampFor(Achievement::factory()->create(['name' => 'Golden Lap', 'tier' => AchievementTier::Gold]), $this->melbourne, SessionType::Race, $driver);
        $this->travelTo('2027-03-16 12:00:00');

        $response = $this->home();

        $response->assertSee('data-home-top="outcome"', false);
        $response->assertSee('2 stamps, 2 drivers.');
        $response->assertSee('No stamps in practice, 1 in qualifying and 1 in the race. GoldRush earned the stamp of the weekend.');
        $response->assertSee('Stamp of the weekend');
        $response->assertSee('data-home-stamps="this-weekend"', false);
        $response->assertSee('New stamps this weekend');
        $response->assertSeeInOrder(['Golden Lap', 'Kerb Hopper']);
        $response->assertDontSee('Lights out in');
    }

    public function test_the_outcome_stays_up_until_the_wednesday_before_the_next_round(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne);
        $this->travelTo('2027-03-23 12:00:00');

        $this->home()->assertSee('data-home-top="outcome"', false)->assertSee('Melbourne');
    }

    public function test_from_the_wednesday_the_preview_takes_over_and_the_stamps_are_last_time_out(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne);
        $this->travelTo('2027-03-24 12:00:00');

        $response = $this->home();

        $response->assertSee('data-home-top="preview"', false);
        $response->assertSee('Shanghai');
        $response->assertSee('Round 2 · 26–28 March 2027 · lights out');
        $response->assertSee('Lights out in');
        $response->assertSee('data-home-stamps="last-time-out"', false);
        $response->assertSee('Last time out');
        $response->assertSee('stamp in Melbourne');
        $response->assertSee('Kerb Hopper');
    }

    public function test_during_the_weekend_the_preview_stays_and_the_stamps_fill_session_by_session(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne);
        $this->stampFor(Achievement::factory()->create(['name' => 'Early Bird']), $this->shanghai, SessionType::Practice1);
        $this->travelTo('2027-03-27 10:00:00');

        $response = $this->home();

        $response->assertSee('data-home-top="preview"', false);
        $response->assertSee('Lights out in');
        $response->assertSee('data-home-stamps="this-weekend"', false);
        $response->assertSee('new in Shanghai');
        $response->assertSee('Early Bird');
        $response->assertDontSee('Kerb Hopper');
    }

    public function test_a_weekend_without_stamps_yet_says_so(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne);
        $this->travelTo('2027-03-26 14:00:00');

        $this->home()
            ->assertSee('data-home-stamps="this-weekend"', false)
            ->assertSee('No stamps yet this weekend.');
    }

    public function test_after_the_next_race_its_outcome_replaces_the_preview(): void
    {
        $this->stampFor(Achievement::factory()->create(['name' => 'Golden Lap']), $this->shanghai);
        $this->travelTo('2027-03-28 20:00:00');

        $this->home()
            ->assertSee('data-home-top="outcome"', false)
            ->assertSee('Shanghai')
            ->assertSee('Stamp of the weekend');
    }

    public function test_each_stamp_card_opens_its_overlay_entry(): void
    {
        $achievement = Achievement::factory()->create(['name' => 'Kerb Hopper']);
        $this->stampFor($achievement, $this->melbourne);
        $this->stampFor($achievement, $this->melbourne);
        $this->travelTo('2027-03-16 12:00:00');

        $response = $this->home();

        $response->assertSee('data-stamp-open="stamp-home-'.$achievement->key.'"', false);
        $response->assertSee('<template id="stamp-home-'.$achievement->key.'">', false);
        $response->assertSee('<span class="home-stamp__count">×2</span>', false);
        $response->assertSee('data-stamp-overlay', false);
    }

    public function test_the_stamp_cards_stop_at_ten_and_link_to_the_race_page_for_the_rest(): void
    {
        foreach (range(1, 12) as $index) {
            $this->stampFor(Achievement::factory()->create(), $this->melbourne);
        }
        $this->travelTo('2027-03-16 12:00:00');

        $response = $this->home();

        $this->assertSame(10, substr_count($response->getContent(), 'class="home-stamp"'));
        $response->assertSee('2 more stamp types on the Melbourne page →');
        $response->assertSee('href="'.route('races.show', [2027, 'australian']).'"', false);
    }

    public function test_the_leaderboard_shows_the_top_five_without_podium_and_links_to_the_full_leaderboard(): void
    {
        $drivers = collect(['Anchor', 'Biscuit', 'Crumple', 'Dogear', 'Eraser', 'Fuse'])
            ->map(fn (string $nickname, int $index): Driver => $this->racer($nickname, $this->team, $index + 1));
        $this->oofscores($this->melbourne, $drivers->mapWithKeys(fn (Driver $driver, int $index): array => [$driver->id => 60 - $index * 10])->all());
        $this->travelTo('2027-03-16 12:00:00');

        $response = $this->home();

        $response->assertSee('After round 1');
        $response->assertDontSee('aria-label="Podium"', false);
        $response->assertSee('leaderboard-table--compact', false);
        preg_match_all('/data-leaderboard-row="(\d+)"/', $response->getContent(), $matches);
        $this->assertSame($drivers->take(5)->pluck('id')->all(), array_map('intval', $matches[1]));
        $response->assertSee('Full leaderboard →');
    }

    public function test_the_stamp_book_line_sums_up_the_season(): void
    {
        $this->stampFor(Achievement::factory()->create(), $this->melbourne);
        $this->travelTo('2027-03-16 12:00:00');

        $response = $this->home();

        $this->assertMatchesRegularExpression('/home-book__count">1<\/span>\s*<span>of \d+ unlocked this season<\/span>/', $response->getContent());
        $response->assertSee('Open the Stamp Book →');
    }

    private function home(): TestResponse
    {
        return $this->get('/home')->assertOk()->assertSee('data-home', false);
    }
}
