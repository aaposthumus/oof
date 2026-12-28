<?php

namespace Tests\Feature\StampBook;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\NicknameStatus;
use App\Enums\RecipientType;
use App\Models\Achievement;
use App\Models\DriverNickname;
use App\Models\Round;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class StampBookPageTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private Round $round;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->travelTo('2027-06-01 12:00:00');
        $this->round = $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Australia');
    }

    public function test_the_stamp_book_stays_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);

        $this->get('/stamp-book')->assertRedirect('/');
        $this->get('/stamp-book/2025')->assertRedirect('/');
    }

    public function test_the_menu_links_to_the_stamp_book(): void
    {
        $this->get('/stamp-book')->assertOk()->assertSee('href="'.route('stamp-book').'"', false);
    }

    public function test_a_season_starts_fully_locked_with_a_spot_per_stamp_type_and_no_names(): void
    {
        $this->stamp('Secret Sauce', AchievementTier::Gold);
        $this->stamp('Hidden Glory', AchievementTier::Silver, AchievementShelf::Glory);

        $response = $this->get('/stamp-book')->assertOk();

        $response->assertSee('<span class="book-summary__count">0</span>', false);
        $response->assertSee('of 2 unlocked this season');
        $response->assertSee('0 of 1 unlocked');
        $response->assertSee('stamp--gold stamp--locked', false);
        $response->assertSee('stamp--silver stamp--locked', false);
        $response->assertDontSee('Secret Sauce');
        $response->assertDontSee('Hidden Glory');
        $response->assertDontSee('data-stamp-src', false);
    }

    public function test_an_earned_stamp_opens_with_its_name_and_owners_and_is_counted(): void
    {
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold);
        $this->stamp('Still Locked', AchievementTier::Bronze);
        $this->stampFor($achievement, $this->round, driver: $this->racer('GoldRush', $this->team(2027, 'ferrari'), 16));

        $response = $this->get('/stamp-book')->assertOk();

        $response->assertSee('<span class="book-summary__count">1</span>', false);
        $response->assertSee('of 2 unlocked this season');
        $response->assertSee('<span class="book-spot__name">Secret Sauce</span>', false);
        $response->assertSee('href="'.url('/stamp-book/2027/'.$achievement->key).'" class="book-spot__button" data-stamp-src="'.url('/stamp-book/2027/'.$achievement->key).'"', false);
        $response->assertSee('GoldRush');
        $response->assertDontSee('Still Locked');
    }

    public function test_pages_put_glory_first_and_the_safety_car_last_each_grouped_by_tier_platinum_first(): void
    {
        $this->stamp('Oof Bronze', AchievementTier::Bronze);
        $this->stamp('Oof Platinum', AchievementTier::Platinum);
        $this->stamp('Glory Gold', AchievementTier::Gold, AchievementShelf::Glory);
        $this->stamp('Safety First', null, AchievementShelf::SafetyCar, ['recipient_type' => RecipientType::SafetyCar]);

        $content = $this->get('/stamp-book')->assertOk()->getContent();

        $order = array_map(fn (string $needle): int => strpos($content, $needle), [
            '>Glory</h2>',
            '>OOF</h2>',
            'book-swatch--platinum',
            'book-swatch--bronze',
            '>The Safety Car</h2>',
            '>No tiers</h3>',
        ]);
        $this->assertNotContains(false, $order);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertStringContainsString('data-book-page="3"', $content);
    }

    public function test_a_page_holds_a_fixed_number_of_spots_and_marks_a_tier_continued(): void
    {
        config(['stamp_book.spots_per_page' => 2]);
        foreach (range(1, 3) as $index) {
            $this->stamp("Bronze {$index}", AchievementTier::Bronze);
        }

        $response = $this->get('/stamp-book')->assertOk();

        $response->assertSee('data-book-page="2"', false);
        $response->assertSee('Bronze, continued');
        $response->assertSee('<span class="book-page__status">continued</span>', false);
    }

    public function test_an_archive_season_uses_the_race_pages_lock_rule(): void
    {
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold);
        $archive = $this->weekend(2025, 8, '2025-05-25');
        $this->stampFor($achievement, $archive, driver: $this->racer('GoldRush', $this->team(2025, 'ferrari'), 16));

        $this->get('/stamp-book/2025')
            ->assertOk()
            ->assertSee('stamp--gold stamp--locked', false)
            ->assertDontSee('Secret Sauce')
            ->assertSee('of 1 unlocked');
    }

    public function test_an_archive_spot_opens_once_the_stamp_is_unlocked_this_season(): void
    {
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold);
        $archive = $this->weekend(2025, 8, '2025-05-25');
        $this->stampFor($achievement, $archive, driver: $this->racer('GoldRush', $this->team(2025, 'ferrari'), 16));
        $this->stampFor($achievement, $this->round);

        $this->get('/stamp-book/2025')
            ->assertOk()
            ->assertSee('<span class="book-spot__name">Secret Sauce</span>', false)
            ->assertSee('GoldRush');
    }

    public function test_a_retired_stamp_has_a_spot_only_in_the_seasons_it_was_earned_and_a_newer_one_not_before_it_existed(): void
    {
        $retired = $this->stamp('Gone Now', AchievementTier::Silver, attributes: ['is_enabled' => false]);
        $this->stamp('New In 2026', AchievementTier::Silver, attributes: ['available_from' => 2026]);
        $archive = $this->weekend(2025, 8, '2025-05-25');
        $this->stampFor($retired, $archive);

        $this->get('/stamp-book/2025')->assertOk()->assertSee('of 1 unlocked');
        $this->get('/stamp-book/2026')->assertOk()->assertSee('of 1 unlocked');
        $this->get('/stamp-book')->assertOk()->assertSee('of 1 unlocked this season');
    }

    public function test_the_oofies_are_not_in_the_book(): void
    {
        $this->stamp('Season Oofie', null, AchievementShelf::Oofies);
        $this->stamp('Secret Sauce', AchievementTier::Gold);

        $this->get('/stamp-book')->assertOk()->assertSee('of 1 unlocked this season');
    }

    public function test_a_picked_driver_sees_his_stamps_with_a_count_others_faded_and_locks_locked(): void
    {
        $team = $this->team(2027, 'ferrari');
        $mine = $this->stamp('Mine Twice', AchievementTier::Gold);
        $theirs = $this->stamp('Theirs Only', AchievementTier::Gold);
        $this->stamp('Nobody Yet', AchievementTier::Gold);
        $driver = $this->racer('GoldRush', $team, 16);
        $this->stampFor($mine, $this->round, driver: $driver);
        $this->stampFor($mine, $this->round, driver: $driver, attributes: ['instance_key' => 'second']);
        $this->stampFor($theirs, $this->round, driver: $this->racer('Other', $team, 55));

        $response = $this->get('/stamp-book?driver=goldrush')->assertOk();

        $response->assertSee('<span data-nickname title="GoldRush" class="book-picker__current">GoldRush</span>', false);
        $response->assertSee('data-book-spot="own"', false);
        $response->assertSee('×2</span>', false);
        $response->assertSee('data-book-spot="others"', false);
        $response->assertSee('data-book-spot="locked"', false);
        $response->assertSee('earned by others');

        $this->get('/stamp-book')->assertOk()->assertDontSee('data-book-spot="others"', false)->assertSee('data-book-spot="open"', false);
    }

    public function test_the_driver_slug_follows_the_cast_page_rules(): void
    {
        $driver = $this->racer('Outlawson', $this->team(2025, 'rb'), 30);
        $first = $driver->nicknames()->first();
        $first->update(['status' => NicknameStatus::Retired]);
        DriverNickname::factory()->evolvingFrom($first)->create(['nickname' => 'LawFirm', 'status' => NicknameStatus::Active]);

        $this->get('/stamp-book?driver=outlawson')->assertStatus(301)->assertRedirect('/stamp-book?driver=lawfirm');
        $this->get('/stamp-book/2025?driver=outlawson')->assertStatus(301)->assertRedirect('/stamp-book/2025?driver=lawfirm');
        $this->get('/stamp-book?driver=nobody')->assertNotFound();
        $this->get('/stamp-book/2027?driver=lawfirm')->assertRedirect('/stamp-book?driver=lawfirm');
        $this->get('/stamp-book/2022')->assertNotFound();
    }

    public function test_a_driver_not_yet_revealed_is_hidden_in_the_book_and_cannot_be_picked(): void
    {
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold);
        $hidden = $this->racer('Plasteri', $this->team(2027, 'mclaren'), 81, driver: ['reveal_at' => '2027-12-01 18:00:00']);
        $this->stampFor($achievement, $this->round, driver: $hidden);

        $response = $this->get('/stamp-book')->assertOk();

        $response->assertSee('headshot--hidden', false);
        $response->assertSee('???');
        $response->assertDontSee('Plasteri');
        $response->assertDontSee('?driver=plasteri');

        $this->get('/stamp-book?driver=plasteri')->assertNotFound();
    }

    public function test_an_archive_driver_without_a_nickname_is_his_number_in_the_picker_never_his_name(): void
    {
        $driver = $this->racer(null, $this->team(2024, 'haas'), 20, driver: ['given_name' => 'Kevin', 'family_name' => 'Magnussen', 'jolpica_driver_id' => 'kevin_magnussen']);

        $this->get('/stamp-book/2024')
            ->assertOk()
            ->assertSee('No. 20')
            ->assertSee('?driver=driver-'.$driver->id, false)
            ->assertDontSee('Magnussen')
            ->assertDontSee('Kevin');

        $this->get('/stamp-book/2024?driver=driver-'.$driver->id)->assertOk()->assertSee('<span data-nickname title="No. 20" class="book-picker__current">No. 20</span>', false);
    }

    public function test_the_overlay_details_load_on_tap_and_are_not_in_the_book_page(): void
    {
        $achievement = $this->earnedThreeTimes();

        $book = $this->get('/stamp-book')->assertOk();
        $book->assertDontSee('Stayed on the grid.');
        $book->assertDontSee('Every time it was earned');

        $details = $this->get('/stamp-book/2027/'.$achievement->key, ['X-Stamp-Overlay' => '1'])->assertOk();

        $details->assertHeader('Vary', 'X-Stamp-Overlay');
        $this->assertStringStartsNotWith('<!DOCTYPE', ltrim($details->getContent()));
        $details->assertDontSee('site-header', false);
        $details->assertSee('Stayed on the grid.');
        $details->assertSee('Earned 3 times by 2 drivers this season');
        $details->assertSeeInOrder(['Who has it most', 'GoldRush', '×2', 'Other', '×1', 'Every time it was earned', 'GoldRush', 'Australia', '14 March 2027', 'GoldRush', 'China', '21 March 2027', 'Other', 'China'], false);
    }

    public function test_without_javascript_a_spot_leads_to_a_page_with_the_same_details(): void
    {
        $achievement = $this->earnedThreeTimes();

        $this->get('/stamp-book/2027/'.$achievement->key.'?driver=goldrush')
            ->assertOk()
            ->assertSee('<!DOCTYPE html>', false)
            ->assertSee('Secret Sauce · Stamp Book 2027 · OOF!')
            ->assertSee('href="'.url('/stamp-book?driver=goldrush').'" class="book-stamp__back"', false)
            ->assertSee('Stayed on the grid.')
            ->assertSeeInOrder(['Who has it most', 'GoldRush', 'Every time it was earned', 'China'], false);

        $this->get('/stamp-book?driver=goldrush')->assertOk()->assertSee('href="'.url('/stamp-book/2027/'.$achievement->key.'?driver=goldrush').'"', false);
    }

    public function test_a_locked_or_unknown_stamp_has_no_details(): void
    {
        $locked = $this->stamp('Nobody Yet', AchievementTier::Gold);
        $glory = $this->stamp('Old Glory', AchievementTier::Gold, attributes: ['available_from' => 2026]);
        $earned = $this->earnedThreeTimes();

        $this->get('/stamp-book/2027/'.$locked->key)->assertNotFound();
        $this->get('/stamp-book/2027/'.$locked->key, ['X-Stamp-Overlay' => '1'])->assertNotFound();
        $this->get('/stamp-book/2025/'.$glory->key)->assertNotFound();
        $this->get('/stamp-book/2027/no_such_stamp')->assertNotFound();
        $this->get('/stamp-book/2022/'.$earned->key)->assertNotFound();
        $this->get('/stamp-book/2025/'.$earned->key)->assertNotFound();
    }

    public function test_more_than_three_owners_show_as_three_headshots_and_a_count(): void
    {
        $team = $this->team(2027, 'ferrari');
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold);
        foreach (range(1, 5) as $number) {
            $this->stampFor($achievement, $this->round, driver: $this->racer("Racer{$number}", $team, $number));
        }

        $this->get('/stamp-book')->assertOk()->assertSee('<span class="book-spot__more">+2</span>', false);
    }

    public function test_the_driver_page_links_to_the_stamp_book_of_its_season(): void
    {
        $this->racer('GoldRush', $this->team(2027, 'ferrari'), 16);
        $this->racer('OldTimer', $this->team(2025, 'haas'), 20);

        $this->get('/cast/goldrush')->assertOk()->assertSee('href="'.url('/stamp-book?driver=goldrush').'"', false);
        $this->get('/cast/oldtimer/2025')->assertOk()->assertSee('href="'.url('/stamp-book/2025?driver=oldtimer').'"', false);
    }

    /**
     * "Secret Sauce", earned twice by GoldRush (Australia, China) and once by Other (China).
     */
    private function earnedThreeTimes(): Achievement
    {
        $team = $this->team(2027, 'ferrari');
        $achievement = $this->stamp('Secret Sauce', AchievementTier::Gold, attributes: ['description' => 'Stayed on the grid.']);
        $second = $this->weekend(2027, 2, '2027-03-21', 'Chinese Grand Prix', 'China');
        $often = $this->racer('GoldRush', $team, 16);
        $this->stampFor($achievement, $this->round, driver: $often);
        $this->stampFor($achievement, $second, driver: $often);
        $this->stampFor($achievement, $second, driver: $this->racer('Other', $team, 55));

        return $achievement;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function stamp(string $name, ?AchievementTier $tier, AchievementShelf $shelf = AchievementShelf::Oof, array $attributes = []): Achievement
    {
        return Achievement::factory()->create(['name' => $name, 'tier' => $tier, 'shelf' => $shelf, ...$attributes]);
    }
}
