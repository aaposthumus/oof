<?php

namespace Tests\Feature\History;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Enums\AwardStatus;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\Round;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\Concerns\BuildsOofies;
use Tests\TestCase;

/**
 * The Hall of Fame and Shame: career rankings over the seasons from 2023,
 * the rarest OOF stamps, the OOFscore Champions and the best season.
 */
class HallOfFameAndShamePageTest extends TestCase
{
    use BuildsCast;
    use BuildsOofies;
    use LazilyRefreshDatabase;

    /**
     * @var array<int, SeasonTeam>
     */
    private array $teams = [];

    /**
     * @var array<int, Round>
     */
    private array $rounds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2026);
        $this->travelTo('2026-12-20 12:00:00');

        foreach ([2022, 2025, 2026] as $year) {
            $this->teams[$year] = $this->team($year, 'rb', '#2c3a66');
            $this->rounds[$year] = $this->weekend($year, 22, "{$year}-11-30", 'Abu Dhabi Grand Prix', 'Abu Dhabi');
        }
    }

    public function test_the_hall_stays_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);

        $this->get('/hall-of-fame-and-shame')->assertRedirect('/');
    }

    public function test_the_hall_has_one_page_marked_in_the_menu_and_labelled_from_2023(): void
    {
        $this->get('/hall-of-fame-and-shame')->assertOk()
            ->assertSee('<title>Hall of Fame and Shame · OOF!</title>', false)
            ->assertSee('data-hall-since>2023 onwards<', false)
            ->assertDontSee('season-switcher', false)
            ->assertSeeInOrder(['site-header__link is-active', 'data-history-toggle'], false)
            ->assertSeeInOrder(['site-header__dropdown-link is-active', 'aria-current="page"', 'Hall of Fame and Shame'], false);

        $this->assertSame(url('/hall-of-fame-and-shame'), route('hall-of-fame-and-shame'));
    }

    public function test_fame_counts_glory_oofies_from_2023_and_only_publishable_ones(): void
    {
        $winner = $this->racer('Anchor', $this->teams[2026], 7);
        $old = $this->racer('Oldtimer', $this->teams[2022], 3);
        $pending = $this->racer('Biscuit', $this->teams[2026], 16);
        $creature = $this->oofie('creature_of_habit', AchievementSide::Glory);

        $this->oofieAward($creature, 2026, $winner, '10 wins');
        $this->oofieAward($creature, 2025, $winner, '8 wins');
        $this->oofieAward($creature, 2022, $old, '15 wins');
        $this->oofieAward($creature, 2026, $pending, '10 wins', ['status' => AwardStatus::Pending]);

        $fame = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'fame');

        $this->assertSame([$winner->id], $this->rowOrder($fame));
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">2</', $fame);
        $this->assertStringContainsString('href="'.url('/cast/anchor/2026').'"', $fame);
    }

    public function test_an_oofie_counts_once_per_driver_per_kind_per_season_and_slow_food_stays_out(): void
    {
        $collector = $this->racer('Anchor', $this->teams[2026], 7);
        $homebody = $this->racer('Biscuit', $this->teams[2026], 16);
        $team = $this->teams[2026];
        $team->update(['pun_name' => 'Bull Run']);
        $mostCollected = $this->oofie('most_collected', AchievementSide::Oof);

        foreach (['Fine Dining ×4', 'Table for One ×3', 'Lapped Dog ×9'] as $detail) {
            $this->oofieAward($mostCollected, 2026, $collector, $detail);
        }
        $this->oofieAward($mostCollected, 2025, $collector, 'Fine Dining ×2');
        $this->oofieAward($this->oofie('homebody', AchievementSide::Oof), 2026, $homebody, '7 retirements');
        $this->oofieAward($this->oofie('slow_food', AchievementSide::Oof, ['recipient_type' => 'team']), 2026, $team, '+26.4 s · Bearman, Emilia Romagna');

        $shame = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'shame-oofies');
        $rows = $this->rows($shame);

        $this->assertSame([$collector->id, $homebody->id], $this->rowOrder($shame));
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">2</', $rows[$collector->id]);
        $this->assertStringContainsString('2<span class="leaderboard-row__unit"> seasons', $rows[$collector->id]);
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">1</', $rows[$homebody->id]);
        $this->assertStringNotContainsString('class="leaderboard-row__name">Bull Run', $shame);
    }

    public function test_a_ranking_keeps_the_top_ten_and_everyone_tied_on_the_last_place(): void
    {
        $homebody = $this->oofie('homebody', AchievementSide::Oof);
        $twice = collect(range(1, 9))->map(fn (int $index): Driver => $this->racer("Twice{$index}", $this->teams[2026], $index));
        $tied = collect(range(1, 2))->map(fn (int $index): Driver => $this->racer("Tied{$index}", $this->teams[2026], 20 + $index));

        foreach ($twice as $driver) {
            $this->oofieAward($homebody, 2025, $driver, '5 retirements');
            $this->oofieAward($homebody, 2026, $driver, '5 retirements');
        }
        foreach ($tied as $driver) {
            $this->oofieAward($homebody, 2026, $driver, '5 retirements');
        }

        $shame = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'shame-oofies');

        $this->assertCount(11, $this->rowOrder($shame));
        $this->assertSame(2, substr_count($shame, '<span class="sr-only">Position </span>10<'));

        $tenth = $this->racer('Thetenth', $this->teams[2026], 40);
        $this->oofieAward($homebody, 2025, $tenth, '5 retirements');
        $this->oofieAward($homebody, 2026, $tenth, '5 retirements');

        $shame = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'shame-oofies');

        $this->assertCount(10, $this->rowOrder($shame));
        $this->assertStringNotContainsString('Tied1', $shame);
    }

    public function test_oof_stamps_count_every_oof_stamp_of_a_driver_and_no_glory_stamp(): void
    {
        $driver = $this->racer('Anchor', $this->teams[2026], 7);
        $other = $this->racer('Biscuit', $this->teams[2026], 16);
        $oof = Achievement::factory()->create(['shelf' => AchievementShelf::Oof]);
        $glory = Achievement::factory()->create(['shelf' => AchievementShelf::Glory]);

        foreach (range(1, 3) as $time) {
            $this->stampFor($oof, $this->rounds[2026], driver: $driver);
        }
        $this->stampFor($oof, $this->rounds[2025], driver: $other);
        $this->stampFor($glory, $this->rounds[2026], driver: $other);
        $this->stampFor($glory, $this->rounds[2026], driver: $other);
        $this->stampFor($glory, $this->rounds[2026], driver: $other);

        $stamps = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'shame-stamps');
        $rows = $this->rows($stamps);

        $this->assertSame([$driver->id, $other->id], $this->rowOrder($stamps));
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">3</', $rows[$driver->id]);
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">1</', $rows[$other->id]);
    }

    public function test_glory_stamps_count_every_glory_stamp_of_a_driver_from_2023_and_nothing_else(): void
    {
        $driver = $this->racer('Anchor', $this->teams[2026], 7);
        $other = $this->racer('Biscuit', $this->teams[2026], 16);
        $old = $this->racer('Oldtimer', $this->teams[2022], 3);
        $pending = $this->racer('Crumple', $this->teams[2026], 22);
        $glory = Achievement::factory()->create(['shelf' => AchievementShelf::Glory]);
        $oof = Achievement::factory()->create(['shelf' => AchievementShelf::Oof]);

        foreach (range(1, 3) as $time) {
            $this->stampFor($glory, $this->rounds[2026], driver: $driver);
        }
        $this->stampFor($glory, $this->rounds[2025], driver: $other);
        foreach (range(1, 5) as $time) {
            $this->stampFor($glory, $this->rounds[2022], driver: $old);
            $this->stampFor($oof, $this->rounds[2026], driver: $other);
            $this->stampFor($glory, $this->rounds[2026], driver: $pending, attributes: ['status' => AwardStatus::Pending]);
        }
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $other, '10 wins');

        $stamps = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'fame-stamps');
        $rows = $this->rows($stamps);

        $this->assertSame([$driver->id, $other->id], $this->rowOrder($stamps));
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">3</', $rows[$driver->id]);
        $this->assertMatchesRegularExpression('/leaderboard-row__score is-sorted">1</', $rows[$other->id]);
        $this->assertStringContainsString('href="'.url('/cast/anchor/2026').'"', $rows[$driver->id]);
    }

    public function test_glory_stamps_follow_glory_oofies_on_the_fame_side_in_the_same_order_as_shame(): void
    {
        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->getContent();

        $this->assertSeeInHtmlOrder(['data-hall="fame"', 'Most glory Oofies', 'data-hall="fame-stamps"', 'Most glory stamps', 'data-hall="shame-oofies"', 'Most OOF Oofies', 'data-hall="shame-stamps"', 'Most OOF stamps'], $content);
    }

    public function test_the_glory_stamps_ranking_keeps_the_top_ten_and_everyone_tied_on_the_last_place(): void
    {
        $glory = Achievement::factory()->create(['shelf' => AchievementShelf::Glory]);
        $drivers = collect(range(1, 11))->map(fn (int $index): Driver => $this->racer("Racer{$index}", $this->teams[2026], $index));

        foreach ($drivers as $index => $driver) {
            foreach (range(1, $index < 9 ? 3 : 2) as $time) {
                $this->stampFor($glory, $this->rounds[2026], driver: $driver);
            }
        }

        $stamps = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'fame-stamps');

        $this->assertCount(11, $this->rowOrder($stamps));
        $this->assertSame(2, substr_count($stamps, '<span class="sr-only">Position </span>10<'));

        $this->stampFor($glory, $this->rounds[2026], driver: $drivers[10]);
        $stamps = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'fame-stamps');

        $this->assertCount(10, $this->rowOrder($stamps));
        $this->assertStringNotContainsString('Racer10', $stamps);
    }

    public function test_the_rarest_oof_stamps_cut_off_at_four_and_lock_like_the_stamp_book(): void
    {
        $holder = $this->racer('Anchor', $this->teams[2026], 7);
        $rare = Achievement::factory()->create(['key' => 'bubble_burst', 'name' => 'Bubble Burst', 'shelf' => AchievementShelf::Oof]);
        $fourTimes = Achievement::factory()->create(['key' => 'clipped_wings', 'name' => 'Clipped Wings', 'shelf' => AchievementShelf::Oof]);
        $fiveTimes = Achievement::factory()->create(['key' => 'fine_dining', 'name' => 'Fine Dining', 'shelf' => AchievementShelf::Oof]);
        $lockedRare = Achievement::factory()->create(['key' => 'old_rare', 'name' => 'Old Rarity', 'shelf' => AchievementShelf::Oof]);
        $old = Achievement::factory()->create(['key' => 'ancient', 'name' => 'Ancient History', 'shelf' => AchievementShelf::Oof]);
        $glory = Achievement::factory()->create(['key' => 'gloryrare', 'name' => 'Glory Rarity', 'shelf' => AchievementShelf::Glory]);

        $this->stampFor($rare, $this->rounds[2026], driver: $holder);
        $this->stampFor($old, $this->rounds[2022], driver: $holder);
        $this->stampFor($glory, $this->rounds[2026], driver: $holder);
        $this->stampFor($rare, $this->rounds[2026], driver: $holder, attributes: ['status' => AwardStatus::Pending]);
        foreach (range(1, 4) as $time) {
            $this->stampFor($fourTimes, $this->rounds[2026], driver: $holder);
        }
        foreach (range(1, 5) as $time) {
            $this->stampFor($fiveTimes, $this->rounds[2026], driver: $holder);
        }
        $this->stampFor($lockedRare, $this->rounds[2025], driver: $holder);

        $rarest = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'rarest');

        $this->assertSeeInHtmlOrder(['data-rare-stamp="bubble_burst"', 'history-rare__count">×1<', 'Bubble Burst', 'Anchor'], $rarest);
        $this->assertSeeInHtmlOrder(['data-rare-stamp="locked"', 'history-rare__count">×1<', 'Locked', 'Locked until it&#039;s earned this season'], $rarest);
        $this->assertSeeInHtmlOrder(['data-rare-stamp="clipped_wings"', 'history-rare__count">×4<'], $rarest);
        $this->assertSame(3, substr_count($rarest, 'data-rare-stamp='));
        foreach (['Fine Dining', 'Old Rarity', 'Ancient History', 'Glory Rarity', '/stamp-book/2025/old_rare'] as $left) {
            $this->assertStringNotContainsString($left, $rarest);
        }
    }

    public function test_a_rare_card_does_not_link_as_a_whole_and_shows_one_holder_per_season_each_linking_to_that_seasons_stamp_book_page(): void
    {
        $anchor = $this->racer('Anchor', $this->teams[2026], 7, driver: ['given_name' => 'Realfirst', 'family_name' => 'Reallast']);
        $biscuit = $this->racer('Biscuit', $this->teams[2025], 16);
        $stamp = Achievement::factory()->create(['key' => 'clipped_wings', 'name' => 'Clipped Wings', 'shelf' => AchievementShelf::Oof]);
        $this->stampFor($stamp, $this->rounds[2026], driver: $anchor);
        $this->stampFor($stamp, $this->rounds[2026], driver: $anchor);
        $this->stampFor($stamp, $this->rounds[2025], driver: $anchor);
        $this->stampFor($stamp, $this->rounds[2025], driver: $biscuit);

        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->getContent();
        $card = $this->between($content, 'data-rare-stamp="clipped_wings"', '</li>');

        $this->assertSame(
            [['2026', 'Anchor', url('/stamp-book/2026/clipped_wings')], ['2025', 'Anchor', url('/stamp-book/2025/clipped_wings')], ['2025', 'Biscuit', url('/stamp-book/2025/clipped_wings')]],
            $this->holders($card),
        );
        $this->assertStringContainsString('history-rare__count">×4<', $card);
        $this->assertStringContainsString('headshot__times">×2<', $this->between($card, 'data-rare-holder="2026"', '</a>'));
        $this->assertSame(0, preg_match('/<a [^>]*class="stamp-tile__button/', $card));
        $this->assertStringContainsString('stamp-tile__button stamp-tile__button--static', $card);
        $this->assertSeeInHtmlOrder(['history-rare__count', 'stamp-tile__name">Clipped Wings', 'stamp-tile__earners', 'data-rare-holder'], $card);
        $this->assertStringNotContainsString('Realfirst', $content);
        $this->assertStringNotContainsString('Reallast', $content);
    }

    public function test_a_team_stamp_shows_the_team_per_season_under_its_stamp_book_name(): void
    {
        $team = $this->teams[2026];
        $team->update(['name' => 'Rb F1 Team', 'pun_name' => 'Bull Run']);
        $earlier = $this->team(2025, 'rb');
        $earlier->update(['name' => 'Rb F1 Team', 'pun_name' => 'Bull Run Again']);
        $drivers = [$this->racer('Anchor', $team, 7), $this->racer('Biscuit', $team, 16)];
        $stamp = Achievement::factory()->create(['key' => 'dropped_the_baton', 'name' => 'Dropped the Baton', 'shelf' => AchievementShelf::Oof, 'recipient_type' => 'team']);
        $this->teamStamp($stamp, $this->rounds[2026], $team, $drivers);
        $this->teamStamp($stamp, $this->rounds[2025], $earlier, $drivers);

        $card = $this->between($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'data-rare-stamp="dropped_the_baton"', '</li>');

        $this->assertSame(
            [['2026', 'Bull Run', url('/stamp-book/2026/dropped_the_baton')], ['2025', 'Bull Run Again', url('/stamp-book/2025/dropped_the_baton')]],
            $this->holders($card),
        );
        $this->assertStringNotContainsString('Rb F1 Team', $card);
    }

    public function test_the_rarest_glory_stamps_mirror_the_oof_ones_on_the_fame_side_after_glory_stamps(): void
    {
        $holder = $this->racer('Anchor', $this->teams[2026], 7);
        $rare = Achievement::factory()->create(['key' => 'plot_twist', 'name' => 'Plot Twist', 'shelf' => AchievementShelf::Glory]);
        $fourTimes = Achievement::factory()->create(['key' => 'class_dismissed', 'name' => 'Class Dismissed', 'shelf' => AchievementShelf::Glory]);
        $fiveTimes = Achievement::factory()->create(['key' => 'podium_pal', 'name' => 'Podium Pal', 'shelf' => AchievementShelf::Glory]);
        $lockedRare = Achievement::factory()->create(['key' => 'old_glory', 'name' => 'Old Glory', 'shelf' => AchievementShelf::Glory]);
        $old = Achievement::factory()->create(['key' => 'ancient_glory', 'name' => 'Ancient Glory', 'shelf' => AchievementShelf::Glory]);
        $oof = Achievement::factory()->create(['key' => 'oofrare', 'name' => 'Oof Rarity', 'shelf' => AchievementShelf::Oof]);

        $this->stampFor($rare, $this->rounds[2026], driver: $holder);
        $this->stampFor($old, $this->rounds[2022], driver: $holder);
        $this->stampFor($oof, $this->rounds[2026], driver: $holder);
        $this->stampFor($rare, $this->rounds[2026], driver: $holder, attributes: ['status' => AwardStatus::Pending]);
        foreach (range(1, 3) as $time) {
            $this->stampFor($fourTimes, $this->rounds[2025], driver: $holder);
        }
        $this->stampFor($fourTimes, $this->rounds[2026], driver: $holder);
        foreach (range(1, 5) as $time) {
            $this->stampFor($fiveTimes, $this->rounds[2026], driver: $holder);
        }
        $this->stampFor($lockedRare, $this->rounds[2025], driver: $holder);

        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->getContent();
        $fame = $this->section($content, 'fame-rarest');

        $this->assertSeeInHtmlOrder(['data-hall="fame-stamps"', 'data-hall="fame-rarest"', 'The rarest glory stamps', 'data-hall="shame-oofies"'], $content);
        $this->assertSeeInHtmlOrder(['data-rare-stamp="plot_twist"', 'history-rare__count">×1<', 'Plot Twist'], $fame);
        $this->assertSeeInHtmlOrder(['data-rare-stamp="class_dismissed"', 'history-rare__count">×4<'], $fame);
        $this->assertSame(['2026', '2025'], array_column($this->holders($this->between($fame, 'data-rare-stamp="class_dismissed"', '</li>')), 0));
        $this->assertSeeInHtmlOrder(['data-rare-stamp="locked"', 'Locked until it&#039;s earned this season'], $fame);
        $this->assertSame(3, substr_count($fame, 'data-rare-stamp='));
        foreach (['Podium Pal', 'Old Glory', 'Ancient Glory', 'Oof Rarity'] as $left) {
            $this->assertStringNotContainsString($left, $fame);
        }
    }

    public function test_the_champions_by_season_and_the_best_single_season_show_every_tie(): void
    {
        $anchor = $this->racer('Anchor', $this->teams[2026], 7);
        $biscuit = $this->racer('Biscuit', $this->teams[2026], 16);
        $earlier = $this->racer('Crumple', $this->teams[2025], 22);
        $champion = $this->oofie('oofscore_champion', AchievementSide::Oof);
        $this->oofieAward($champion, 2026, $anchor, '900 points');
        $this->oofieAward($champion, 2026, $biscuit, '900 points');
        $this->oofieAward($champion, 2025, $earlier, '700 points');
        $this->oofscores($this->rounds[2026], [$anchor->id => 900, $biscuit->id => 900]);
        $this->oofscores($this->rounds[2025], [$earlier->id => 700]);

        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->getContent();
        $champions = $this->section($content, 'champions');

        $this->assertSeeInHtmlOrder(['Anchor', '2026 · 900 OOFscore points', 'Biscuit', '2026 · 900 OOFscore points', 'Crumple', '2025 · 700 OOFscore points'], $champions);
        $this->assertStringContainsString('href="'.url('/cast/crumple/2025').'"', $champions);

        $best = $this->section($content, 'best-season');
        $this->assertSame(2, substr_count($best, 'Best single season · 2026'));
        $this->assertSeeInHtmlOrder(['Anchor', '900<span class="leaderboard-mover__unit">OOFscore</span>', 'Biscuit', '900<span class="leaderboard-mover__unit">OOFscore</span>'], $best);
        $this->assertStringNotContainsString('Crumple', $best);

        $this->assertSeeInHtmlOrder(['data-champion-season="2025"', 'data-hall="best-season"'], $champions);
        $this->assertSame(1, substr_count($champions, 'class="race-section-head"'));
        $this->assertSeeInHtmlOrder(['class="race-section-head"', 'data-champion-season="2026"', 'data-hall="best-season"'], $champions);
    }

    public function test_a_champion_in_a_season_whose_oofie_is_locked_shows_as_a_lock(): void
    {
        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2025, $this->racer('Crumple', $this->teams[2025], 22), '700 points');

        $champions = $this->section($this->get('/hall-of-fame-and-shame')->assertOk()->getContent(), 'champions');

        $this->assertSeeInHtmlOrder(['data-champion-season="2025"', '2025', 'Locked until it&#039;s earned this season'], $champions);
        $this->assertStringNotContainsString('Crumple', $champions);
    }

    public function test_drivers_show_by_nickname_never_by_their_real_name(): void
    {
        $driver = $this->racer('Anchor', $this->teams[2026], 7, driver: ['given_name' => 'Realfirst', 'family_name' => 'Reallast']);
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $driver, '10 wins');
        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $driver, '900 points');
        $this->oofscores($this->rounds[2026], [$driver->id => 900]);
        $this->stampFor(Achievement::factory()->create(['shelf' => AchievementShelf::Glory]), $this->rounds[2026], driver: $driver);

        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->getContent();

        $this->assertStringContainsString('Anchor', $this->section($content, 'fame-stamps'));
        $this->assertStringNotContainsString('Realfirst', $content);
        $this->assertStringNotContainsString('Reallast', $content);
    }

    private function section(string $content, string $key): string
    {
        $start = strpos($content, 'data-hall="'.$key.'"');
        $this->assertNotFalse($start, "Missing section: {$key}");

        return substr($content, $start, strpos($content, '</section>', $start) - $start);
    }

    /**
     * Each holder entry of a rare card: season, nickname and link.
     *
     * @return list<array{string, string, string}>
     */
    private function holders(string $card): array
    {
        preg_match_all('/<a href="([^"]+)" class="stamp-tile__earner" data-rare-holder="(\d+)">.*?nickname-label--sm">([^<]+)</s', $card, $matches, PREG_SET_ORDER);

        return array_map(fn (array $match): array => [$match[2], $match[3], $match[1]], $matches);
    }

    private function between(string $content, string $from, string $to): string
    {
        $start = strpos($content, $from);
        $this->assertNotFalse($start, "Missing: {$from}");

        return substr($content, $start, strpos($content, $to, $start) - $start);
    }

    /**
     * @return list<int>
     */
    private function rowOrder(string $content): array
    {
        preg_match_all('/data-career-row="(\d+)"/', $content, $matches);

        return array_map('intval', $matches[1]);
    }

    /**
     * @return array<int, string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/data-career-row="(\d+)">(.*?)<\/li>/s', $content, $matches, PREG_SET_ORDER);

        return collect($matches)->mapWithKeys(fn (array $match): array => [(int) $match[1] => $match[2]])->all();
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertSeeInHtmlOrder(array $needles, string $html): void
    {
        $offset = 0;

        foreach ($needles as $needle) {
            $position = strpos($html, $needle, $offset);
            $this->assertNotFalse($position, "Missing, or out of order: {$needle}");
            $offset = $position + strlen($needle);
        }
    }
}
