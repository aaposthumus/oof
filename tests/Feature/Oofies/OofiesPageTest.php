<?php

namespace Tests\Feature\Oofies;

use App\Enums\AchievementSide;
use App\Enums\AwardStatus;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\SeasonTeam;
use App\Support\Oofies\OofiesSeason;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\Concerns\BuildsOofies;
use Tests\TestCase;

/**
 * The Oofies page: a season's OOFscore Champion and its Oofies by side,
 * with the season switcher and the lock rule of the other season pages.
 */
class OofiesPageTest extends TestCase
{
    use BuildsCast;
    use BuildsOofies;
    use LazilyRefreshDatabase;

    private SeasonTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->travelTo('2027-06-01 12:00:00');
        $this->team = $this->team(2026, 'rb', '#2c3a66');
    }

    public function test_the_oofies_stay_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);

        $this->get('/oofies')->assertRedirect('/');
        $this->get('/oofies/2025')->assertRedirect('/');
    }

    public function test_only_the_served_seasons_have_oofies_and_the_current_one_lives_on_the_bare_url(): void
    {
        $this->get('/oofies/2022')->assertNotFound();
        $this->get('/oofies/2028')->assertNotFound();
        $this->get('/oofies/2027')->assertRedirect('/oofies');
        $this->get('/oofies')->assertOk()->assertSee('<title>The Oofies 2027 · OOF!</title>', false);
        $this->get('/oofies/2023')->assertOk()->assertSee('<title>The Oofies 2023 · OOF!</title>', false);

        $this->assertSame(url('/oofies'), OofiesSeason::url(2027));
        $this->assertSame(url('/oofies/2025'), OofiesSeason::url(2025));
    }

    public function test_the_menu_item_is_active_on_the_oofies_and_their_archive_seasons(): void
    {
        $this->get('/oofies')->assertOk()
            ->assertSee('href="'.url('/oofies').'"', false)
            ->assertSeeInOrder(['site-header__link is-active', 'data-history-toggle'], false)
            ->assertSeeInOrder(['site-header__dropdown-link is-active', 'aria-current="page"', 'The Oofies'], false);

        $this->get('/oofies/2025')->assertOk()
            ->assertSeeInOrder(['site-header__dropdown-link is-active', 'aria-current="true"', 'The Oofies'], false);
    }

    public function test_the_season_switcher_steps_through_the_seasons_like_the_leaderboard(): void
    {
        $this->get('/oofies/2023')->assertOk()
            ->assertSee('season-switcher__arrow is-disabled', false)
            ->assertSee('href="'.url('/oofies/2024').'"', false);

        $this->get('/oofies/2026')->assertOk()
            ->assertSee('href="'.url('/oofies/2025').'"', false)
            ->assertSee('href="'.url('/oofies').'"', false);
    }

    public function test_a_season_without_final_oofies_says_they_come_after_the_final_race(): void
    {
        config(['oofies.seasons.2027.pending' => 'Awarded after the final race.']);
        $driver = $this->racer('Anchor', $this->team(2027, 'rb'), 7);
        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2027, $driver, '120 points', ['status' => AwardStatus::Pending]);

        $this->get('/oofies')->assertOk()
            ->assertSee('data-oofies-pending', false)
            ->assertSee('Awarded after the final race.')
            ->assertDontSee('data-oofies-champion', false)
            ->assertDontSee('data-oofie=', false);
    }

    public function test_the_champion_leads_then_the_oofies_by_side_with_how_they_are_earned_and_their_winners(): void
    {
        $champion = $this->racer('Anchor', $this->team, 7);
        $winner = $this->racer('Biscuit', $this->team, 16);
        $this->wonThisSeasonToo(['oofscore_champion', 'creature_of_habit', 'homebody']);

        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $champion, '1970 points');
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $winner, '10 wins');
        $this->oofieAward($this->oofie('homebody', AchievementSide::Oof), 2026, $champion, '7 retirements');

        $content = $this->get('/oofies/2026')->assertOk()->getContent();

        $hero = $this->between($content, 'data-oofies-champion', '</section>');
        $this->assertSeeInHtmlOrder(['OOFscore Champion · 2026', 'href="'.url('/cast/anchor/2026').'"', 'Anchor', '1970 OOFscore points', 'Top of the OOFscore at the end of the season.'], $hero);
        $this->assertStringContainsString('cast-plate', $hero);

        $this->assertSeeInHtmlOrder(['data-oofies-champion', 'data-oofies-side="glory"', 'data-oofie="creature_of_habit"', 'data-oofies-side="oof"', 'data-oofie="homebody"'], $content);
        $this->assertStringNotContainsString('data-oofie="oofscore_champion"', $content);

        $card = $this->card($content, 'creature_of_habit');
        $this->assertSeeInHtmlOrder(['Creature Of Habit', 'Most Grand Prix wins of the season.', 'href="'.url('/cast/biscuit/2026').'"', 'Biscuit', '10 wins'], $card);
        $this->assertStringContainsString('class="headshot', $card);
    }

    public function test_only_publishable_awards_of_the_season_count(): void
    {
        $shown = $this->racer('Anchor', $this->team, 7);
        $pending = $this->racer('Biscuit', $this->team, 16);
        $sensitive = $this->racer('Crumple', $this->team, 22);
        $otherSeason = $this->racer('Dogear', $this->team(2025, 'rb'), 33);
        $this->wonThisSeasonToo(['usual_suspect']);
        $usualSuspect = $this->oofie('usual_suspect', AchievementSide::Oof);

        $this->oofieAward($usualSuspect, 2026, $shown, '6 penalties');
        $this->oofieAward($usualSuspect, 2026, $pending, '6 penalties', ['status' => AwardStatus::Pending]);
        $this->oofieAward($usualSuspect, 2026, $sensitive, '6 penalties', ['is_sensitive' => true, 'sensitivity_note' => 'Test']);
        $this->oofieAward($usualSuspect, 2025, $otherSeason, '9 penalties');

        $card = $this->card($this->get('/oofies/2026')->assertOk()->getContent(), 'usual_suspect');

        $this->assertStringContainsString('Anchor', $card);
        $this->assertStringNotContainsString('Biscuit', $card);
        $this->assertStringNotContainsString('Crumple', $card);
        $this->assertStringNotContainsString('Dogear', $card);
    }

    public function test_a_tie_shows_every_winner(): void
    {
        $first = $this->racer('Anchor', $this->team, 7);
        $second = $this->racer('Biscuit', $this->team, 16);
        $this->wonThisSeasonToo(['oofscore_champion', 'morning_person']);

        foreach ([$first, $second] as $driver) {
            $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $driver, '500 points');
            $this->oofieAward($this->oofie('morning_person', AchievementSide::Glory), 2026, $driver, '8 poles');
        }

        $content = $this->get('/oofies/2026')->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'data-oofies-champion'));
        $this->assertSeeInHtmlOrder(['Anchor', 'Biscuit'], $this->card($content, 'morning_person'));
    }

    public function test_most_collected_is_one_card_grouped_per_stamp_with_every_holder(): void
    {
        $anchor = $this->racer('Anchor', $this->team, 7);
        $biscuit = $this->racer('Biscuit', $this->team, 16);
        $this->wonThisSeasonToo(['most_collected']);
        $mostCollected = $this->oofie('most_collected', AchievementSide::Oof);

        $this->oofieAward($mostCollected, 2026, $anchor, 'Table for One ×3');
        $this->oofieAward($mostCollected, 2026, $anchor, 'Fine Dining ×4');
        $this->oofieAward($mostCollected, 2026, $biscuit, 'Fine Dining ×4');

        $content = $this->get('/oofies/2026')->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, 'data-oofie="most_collected"'));
        $card = $this->card($content, 'most_collected');
        $this->assertSame(2, substr_count($card, 'data-oofie-group'));
        $this->assertSame(1, substr_count($card, 'Fine Dining ×4'));
        $this->assertSeeInHtmlOrder(['Fine Dining ×4', 'Anchor', 'Biscuit', 'Table for One ×3', 'Anchor'], $card);
        $this->assertSame(3, preg_match_all('/<a href="[^"]+" class="stamp-tile__earner">\s*<span class="headshot[^>]*>.*?<span data-nickname title="(?:Anchor|Biscuit)" class="stamp-sheet__when">(?:Anchor|Biscuit)</s', $card));
    }

    public function test_slow_food_goes_to_the_team_under_its_pun_name_without_the_drivers_name(): void
    {
        $team = $this->team(2026, 'haas', '#b6babd');
        $team->update(['name' => 'Haas F1 Team', 'pun_name' => 'Has a Go']);
        $this->wonThisSeasonToo(['slow_food']);
        $this->oofieAward($this->oofie('slow_food', AchievementSide::Oof, ['recipient_type' => 'team']), 2026, $team, '+26.4 s · Bearman, Emilia Romagna');

        $content = $this->get('/oofies/2026')->assertOk()->getContent();
        $card = $this->card($content, 'slow_food');

        $this->assertSeeInHtmlOrder(['The team with the season&#039;s slowest pit stop.', 'Has a Go', 'Emilia Romagna · 26.4 s lost in one stop'], $card);
        $this->assertStringNotContainsString('Bearman', $content);
        $this->assertStringNotContainsString('Haas F1 Team', $content);
    }

    public function test_an_archive_oofie_not_won_in_the_current_season_is_locked_and_fastest_food_is_not_awarded_yet(): void
    {
        $driver = $this->racer('Anchor', $this->team, 7);
        $this->wonThisSeasonToo(['creature_of_habit']);
        $this->oofie('fastest_food', AchievementSide::Glory, ['recipient_type' => 'team', 'is_manual' => true]);
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $driver, '10 wins');
        $this->oofieAward($this->oofie('like_a_metronome', AchievementSide::Glory), 2026, $driver, 'at the flag in all 22 Grands Prix');
        $this->oofie('perfect_attendance', AchievementSide::Glory);

        $content = $this->get('/oofies/2026')->assertOk()->getContent();
        $locked = $this->between($content, 'data-oofies-side="glory"', '</section>');

        $this->assertStringContainsString('data-oofie="creature_of_habit"', $locked);
        $this->assertSame(3, substr_count($locked, 'data-oofie="locked"'));
        $this->assertSeeInHtmlOrder(['Not awarded yet', 'Locked until it&#039;s earned this season', 'Nobody won it this season'], $locked);
        $this->assertStringNotContainsString('Like A Metronome', $content);
        $this->assertStringNotContainsString('Saw the flag', $content);
        $this->assertStringNotContainsString('Fastest Food', $content);
        $this->assertStringNotContainsString('/stamps/like_a_metronome/', $content);
    }

    public function test_the_current_season_is_never_locked_by_the_rule(): void
    {
        $driver = $this->racer('Anchor', $this->team(2027, 'rb'), 7);
        $this->oofieAward($this->oofie('like_a_metronome', AchievementSide::Glory), 2027, $driver, 'at the flag in all 24 Grands Prix');

        $this->assertStringContainsString('Saw the flag in all 24 Grands Prix', $this->card($this->get('/oofies')->assertOk()->getContent(), 'like_a_metronome'));
    }

    public function test_drivers_show_by_nickname_never_by_their_real_name(): void
    {
        $named = $this->racer('Anchor', $this->team, 7, driver: ['given_name' => 'Realfirst', 'family_name' => 'Reallast']);
        $unnamed = $this->racer(null, $this->team, 31, driver: ['given_name' => 'Othergiven', 'family_name' => 'Otherfamily']);
        $this->wonThisSeasonToo(['oofscore_champion', 'homebody']);
        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $named, '900 points');
        $this->oofieAward($this->oofie('homebody', AchievementSide::Oof), 2026, $unnamed, '7 retirements');

        $content = $this->get('/oofies/2026')->assertOk()->getContent();

        $this->assertStringContainsString('Anchor', $content);
        $this->assertStringContainsString('No. 31', $this->card($content, 'homebody'));

        foreach (['Realfirst', 'Reallast', 'Othergiven', 'Otherfamily'] as $realName) {
            $this->assertStringNotContainsString($realName, $content);
        }
    }

    /**
     * Give these Oofies a publishable award in the current season, so the
     * lock rule opens them on the archive pages.
     *
     * @param  list<string>  $keys
     */
    private function wonThisSeasonToo(array $keys): void
    {
        $team = $this->team(2027, 'rb');

        foreach ($keys as $key) {
            $achievement = Achievement::query()->where('key', $key)->first()
                ?? $this->oofie($key, in_array($key, ['creature_of_habit', 'morning_person', 'like_a_metronome'], true) ? AchievementSide::Glory : AchievementSide::Oof, $key === 'slow_food' ? ['recipient_type' => 'team'] : []);

            $key === 'slow_food'
                ? $this->oofieAward($achievement, 2027, $team, null, ['status' => AwardStatus::Final])
                : $this->oofieAward($achievement, 2027, Driver::factory()->create(), null);
        }
    }

    private function card(string $content, string $key): string
    {
        return $this->between($content, 'data-oofie="'.$key.'"', '</article>');
    }

    private function between(string $content, string $from, string $to): string
    {
        $start = strpos($content, $from);
        $this->assertNotFalse($start, "Missing: {$from}");

        return substr($content, $start, strpos($content, $to, $start) - $start);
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
