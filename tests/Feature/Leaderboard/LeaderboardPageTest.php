<?php

namespace Tests\Feature\Leaderboard;

use App\Enums\AchievementShelf;
use App\Enums\DriverRole;
use App\Enums\LeaderboardSort;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\OofscoreStanding;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonTeam;
use App\Support\Leaderboard\Leaderboard;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class LeaderboardPageTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private SeasonTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->travelTo('2027-06-01 12:00:00');
        $this->team = $this->team(2027, 'rb', '#2c3a66');
    }

    public function test_the_leaderboard_stays_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);

        $this->get('/leaderboard')->assertRedirect('/');
        $this->get('/leaderboard/2025')->assertRedirect('/');
    }

    public function test_the_menu_item_is_active_on_the_leaderboard_and_its_archive_seasons(): void
    {
        $this->get('/leaderboard')->assertOk()
            ->assertSee('<title>Leaderboard 2027 · OOF!</title>', false)
            ->assertSee('href="'.url('/leaderboard').'"', false)
            ->assertSeeInOrder(['site-header__link is-active', 'aria-current="page"', 'Leaderboard'], false);

        $this->get('/leaderboard/2025')->assertOk()
            ->assertSeeInOrder(['site-header__link is-active', 'aria-current="true"', 'Leaderboard'], false);
    }

    public function test_only_the_served_seasons_have_a_leaderboard_and_the_current_one_lives_on_the_bare_url(): void
    {
        $this->get('/leaderboard/2022')->assertNotFound();
        $this->get('/leaderboard/2028')->assertNotFound();
        $this->get('/leaderboard/2027')->assertRedirect('/leaderboard');
        $this->get('/leaderboard/2027?sort=oofs')->assertRedirect('/leaderboard?sort=oofs');

        $this->assertSame(url('/leaderboard/2025?sort=stamps'), Leaderboard::url(2025, LeaderboardSort::Stamps));
        $this->assertSame(url('/leaderboard'), Leaderboard::url(2027));
    }

    public function test_before_round_1_everyone_is_on_zero_in_alphabetical_order_without_podium_moves_or_movers(): void
    {
        config(['leaderboard.seasons.2027' => ['headline' => 'Who has been the most OOF so far?', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count.']]);
        $zed = $this->racer('Zipper', $this->team, 9);
        $abe = $this->racer('Anchor', $this->team, 7);
        $mid = $this->racer('Middling', $this->team(2027, 'ferrari', '#c7402f'), 16);

        $content = $this->get('/leaderboard')->assertOk()
            ->assertSee('before round 1')
            ->assertSee('Who has been the most OOF so far?')
            ->assertSee('Everyone starts on zero. Only OOF stamps count.')
            ->assertDontSee('aria-label="Podium"', false)
            ->assertDontSee('Biggest climber')
            ->assertDontSee('leaderboard-move', false)
            ->getContent();

        $this->assertSame([$abe->id, $mid->id, $zed->id], $this->rowOrder($content));
        $this->assertSame(3, substr_count($content, 'No position yet'));
        $this->assertSame(3, preg_match_all('/leaderboard-row__score is-sorted">0</', $content));
    }

    public function test_rows_follow_the_oofscore_with_places_moves_and_drivers_without_a_score_last(): void
    {
        [$first, $second, $third, $fourth] = $this->grid(['Anchor', 'Biscuit', 'Crumple', 'Dogear']);
        $newcomer = $this->racer('Eraser', $this->team, 50);
        $scoreless = $this->racer('Aardvark', $this->team, 60);
        $round1 = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');
        $round2 = $this->weekend(2027, 2, '2027-03-14', 'Chinese Grand Prix', 'Shanghai');
        $this->oofscores($round1, [$second->id => 30, $first->id => 20, $third->id => 10, $fourth->id => 5]);
        $this->oofscores($round2, [$first->id => 121, $second->id => 40, $third->id => 25, $newcomer->id => 10, $fourth->id => 5]);

        $content = $this->get('/leaderboard')->assertOk()
            ->assertSee('after round 2')
            ->assertSee('Shanghai')
            ->getContent();

        $this->assertSame([$first->id, $second->id, $third->id, $newcomer->id, $fourth->id, $scoreless->id], $this->rowOrder($content));
        $rows = $this->rows($content);
        $this->assertStringContainsString('▲1', $rows[$first->id]);
        $this->assertStringContainsString('121', $rows[$first->id]);
        $this->assertStringContainsString('is-first', $rows[$first->id]);
        $this->assertStringContainsString('▼1', $rows[$second->id]);
        $this->assertStringContainsString('same place', $rows[$third->id]);
        $this->assertStringContainsString('>new<', $rows[$newcomer->id]);
        $this->assertStringContainsString('▼1', $rows[$fourth->id]);
        $this->assertStringContainsString('No position yet', $rows[$scoreless->id]);
        $this->assertStringNotContainsString('leaderboard-move', $rows[$scoreless->id]);
    }

    public function test_the_podium_is_the_oofscore_top_three_with_portraits_numbers_moves_and_scores(): void
    {
        [$first, $second, $third, $fourth] = $this->grid(['Anchor', 'Biscuit', 'Crumple', 'Dogear']);
        $round1 = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');
        $round2 = $this->weekend(2027, 2, '2027-03-14', 'Chinese Grand Prix', 'Shanghai');
        $this->oofscores($round1, [$second->id => 30, $first->id => 20, $third->id => 10, $fourth->id => 5]);
        $this->oofscores($round2, [$first->id => 60, $second->id => 40, $third->id => 25, $fourth->id => 5]);

        $podium = $this->between($this->get('/leaderboard?sort=glorious')->assertOk()->getContent(), 'aria-label="Podium"', '</section>');

        $this->assertSeeInHtmlOrder(['leaderboard-podium__slot--1', 'character · Anchor', 'Anchor', '▲1 place', '60', 'leaderboard-podium__place">1'], $podium);
        $this->assertSeeInHtmlOrder(['leaderboard-podium__slot--2', 'Biscuit', '▼1 place', '40'], $podium);
        $this->assertSeeInHtmlOrder(['leaderboard-podium__slot--3', 'Crumple', '25'], $podium);
        $this->assertStringNotContainsString('Dogear', $podium);
        $this->assertStringContainsString('href="'.url('/cast/anchor/2027').'"', $podium);
    }

    public function test_the_sort_tabs_reorder_the_rows_and_keep_the_oofscore_position(): void
    {
        [$leader, $runnerUp] = $this->grid(['Anchor', 'Biscuit']);
        $round = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');
        $glory = Achievement::factory()->create(['shelf' => AchievementShelf::Glory]);
        $oof = Achievement::factory()->create(['shelf' => AchievementShelf::Oof]);
        $this->stampFor($oof, $round, driver: $leader);
        $this->stampFor($glory, $round, driver: $runnerUp);
        $this->stampFor($glory, $round, driver: $runnerUp);
        $this->oofscores($round, [$leader->id => 25, $runnerUp->id => 0]);

        $content = $this->get('/leaderboard?sort=glorious')->assertOk()
            ->assertSeeInOrder(['leaderboard-tabs__tab is-active', 'aria-current="true"', 'Glorious'], false)
            ->assertSee('href="'.url('/leaderboard?sort=oofs').'#standings"', false)
            ->assertSeeInOrder(['leaderboard-table__count is-sorted', 'Glorious'], false)
            ->getContent();

        $this->assertSame([$runnerUp->id, $leader->id], $this->rowOrder($content));
        $rows = $this->rows($content);
        $this->assertMatchesRegularExpression('/Position <\/span>2.*leaderboard-row__count is-sorted">2<span class="leaderboard-row__unit"> glorious/s', $rows[$runnerUp->id]);
        $this->assertMatchesRegularExpression('/Position <\/span>1.*>1<span class="leaderboard-row__unit"> stamps.*>0<span class="leaderboard-row__unit"> glorious.*>1<span class="leaderboard-row__unit"> oofs/s', $rows[$leader->id]);

        $this->assertSame([$leader->id, $runnerUp->id], $this->rowOrder($this->get('/leaderboard?sort=nonsense')->assertOk()->getContent()));
    }

    public function test_stamp_counts_are_the_publishable_glory_and_oof_stamps_of_the_season(): void
    {
        [$driver] = $this->grid(['Anchor']);
        $round = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');
        $lastYear = $this->weekend(2026, 1, '2026-03-08', 'Australian Grand Prix', 'Melbourne');
        $oof = Achievement::factory()->create(['shelf' => AchievementShelf::Oof]);
        $this->stampFor($oof, $round, driver: $driver);
        $this->stampFor($oof, $round, driver: $driver, attributes: ['status' => 'pending']);
        $this->stampFor($oof, $lastYear, driver: $driver);
        $this->stampFor(Achievement::factory()->create(['shelf' => AchievementShelf::SafetyCar]), $round, driver: $driver);
        $this->oofscores($round, [$driver->id => 10]);

        $board = Leaderboard::for(2027, Season::query()->where('year', 2027)->first());

        $this->assertSame(1, $board->rows->first()->oofs);
        $this->assertSame(0, $board->rows->first()->glorious);
        $this->assertSame(1, $board->rows->first()->stamps());
    }

    public function test_the_climber_tie_goes_to_the_larger_gain_and_the_faller_tie_to_the_smaller_gain_then_alphabetically(): void
    {
        [$a, $b, $c, $d, $e, $f] = $this->grid(['Anchor', 'Biscuit', 'Crumple', 'Dogear', 'Eraser', 'Fuse']);
        $round1 = $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');
        $round2 = $this->weekend(2027, 2, '2027-03-14', 'Chinese Grand Prix', 'Shanghai');
        $this->standings($round1, [$a->id => [60, 1], $b->id => [50, 2], $c->id => [40, 3], $d->id => [30, 4], $e->id => [20, 5], $f->id => [10, 6]]);

        // Eraser and Fuse both climb 3 places; Fuse gains more (75 to 70). Biscuit, Crumple and
        // Dogear all drop 2 places; Crumple and Dogear gain least (5, Biscuit 10): alphabetical
        // picks Crumple.
        $this->standings($round2, [$a->id => [100, 1], $e->id => [90, 2], $f->id => [85, 3], $b->id => [60, 4], $c->id => [45, 5], $d->id => [35, 6]]);

        $board = Leaderboard::for(2027, Season::query()->where('year', 2027)->first());

        $this->assertSame($f->id, $board->biggestClimber()->driver->driver->id);
        $this->assertSame(3, $board->biggestClimber()->change);
        $this->assertSame($c->id, $board->biggestFaller()->driver->driver->id);
        $this->assertSame(-2, $board->biggestFaller()->change);

        $this->get('/leaderboard')->assertOk()
            ->assertSeeTextInOrder(['Fuse', 'Biggest climber', '3 places', 'Crumple', 'Biggest faller', '2 places']);
    }

    public function test_a_long_nickname_is_rendered_whole_with_its_title_for_the_fit_script(): void
    {
        $name = str_repeat('Bearly', 10).'Last';
        [$a] = $this->grid([$name]);
        $this->oofscores($this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'), [$a->id => 20]);

        $this->get('/leaderboard')->assertOk()
            ->assertSee('data-nickname title="'.$name.'"', false)
            ->assertSee('>'.$name.'</', false);
    }

    public function test_once_round_1_has_run_only_the_explanation_stays_in_the_intro(): void
    {
        config(['leaderboard.seasons.2027' => ['headline' => 'So far', 'before_start' => 'Everyone starts on zero.', 'intro' => 'Only OOF stamps count.']]);
        [$a] = $this->grid(['Anchor']);
        $this->oofscores($this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'), [$a->id => 20]);

        $this->get('/leaderboard')->assertOk()
            ->assertSee('Only OOF stamps count.')
            ->assertDontSee('Everyone starts on zero.');
    }

    public function test_after_round_1_there_is_no_climber_or_faller_yet(): void
    {
        [$a, $b] = $this->grid(['Anchor', 'Biscuit']);
        $this->oofscores($this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'), [$a->id => 20, $b->id => 10]);

        $this->get('/leaderboard')->assertOk()
            ->assertSee('aria-label="Podium"', false)
            ->assertDontSee('Biggest climber')
            ->assertDontSee('leaderboard-move', false);
    }

    public function test_reserves_and_stand_ins_are_on_the_board(): void
    {
        [$regular] = $this->grid(['Anchor']);
        $reserve = $this->racer('Benchwarmer', $this->team, 40, ['role' => DriverRole::Reserve]);
        $standIn = $this->racer('Cover', $this->team, 41, ['first_round_number' => 1, 'last_round_number' => 1]);

        $this->assertSame([$regular->id, $reserve->id, $standIn->id], $this->rowOrder($this->get('/leaderboard')->assertOk()->getContent()));
    }

    public function test_a_driver_still_to_be_revealed_is_a_silhouette_without_name_number_or_link(): void
    {
        $hidden = $this->racer('Plasteri', $this->team, 81, driver: ['reveal_at' => '2027-07-01 18:00:00', 'given_name' => 'Oscar', 'family_name' => 'Piastri']);
        [$known] = $this->grid(['Anchor']);
        $this->oofscores($this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'), [$hidden->id => 30, $known->id => 10]);

        $content = $this->get('/leaderboard')->assertOk()
            ->assertDontSee('Plasteri')
            ->assertDontSee('Piastri')
            ->assertDontSee('/cast/plasteri', false)
            ->getContent();

        $row = $this->rows($content)[$hidden->id];
        $this->assertStringContainsString('<span data-nickname title="???" class="leaderboard-row__name">???</span>', $row);
        $this->assertStringContainsString('A driver still to be revealed', $row);
        $this->assertStringNotContainsString('leaderboard-row__number', $row);
        $this->assertStringContainsString('A driver still to be revealed', $this->between($content, 'aria-label="Podium"', '</section>'));
    }

    public function test_an_archive_season_shows_its_final_standings_with_number_names_and_links_for_that_season(): void
    {
        $team = $this->team(2025, 'rb');
        $nameless = $this->racer(null, $team, 22, driver: ['given_name' => 'Yuki', 'family_name' => 'Tsunoda']);
        $named = $this->racer('Anchor', $team, 7);
        $this->oofscores($this->weekend(2025, 1, '2025-03-16', 'Australian Grand Prix', 'Melbourne'), [$named->id => 20, $nameless->id => 10]);
        $this->oofscores($this->weekend(2025, 24, '2025-12-07', 'Abu Dhabi Grand Prix', 'Abu Dhabi'), [$nameless->id => 90, $named->id => 50]);

        $content = $this->get('/leaderboard/2025')->assertOk()
            ->assertSee('<title>Leaderboard 2025 · OOF!</title>', false)
            ->assertSee('after round 24')
            ->assertSee('Abu Dhabi')
            ->assertSee('No. 22')
            ->assertDontSee('Tsunoda')
            ->assertSee('href="'.url('/cast/driver-'.$nameless->id.'/2025').'"', false)
            ->assertSee('href="'.url('/cast/anchor/2025').'"', false)
            ->assertSee('href="'.url('/leaderboard/2024').'"', false)
            ->assertSee('href="'.url('/leaderboard/2026').'"', false)
            ->getContent();

        $this->assertSame([$nameless->id, $named->id], $this->rowOrder($content));
    }

    public function test_a_season_without_a_line_up_says_so(): void
    {
        $this->get('/leaderboard/2024')->assertOk()->assertSee('The 2024 line-up isn’t in yet.');
    }

    public function test_the_top_of_the_table_is_a_component_with_the_podium_and_the_first_rows(): void
    {
        $drivers = $this->grid(['Anchor', 'Biscuit', 'Crumple', 'Dogear', 'Eraser', 'Fuse', 'Glue']);
        $this->oofscores(
            $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne'),
            collect($drivers)->mapWithKeys(fn (Driver $driver, int $index): array => [$driver->id => 70 - $index * 10])->all(),
        );

        $html = Blade::render('<x-leaderboard.top :board="$board" :rows="5" :more="$more" />', [
            'board' => Leaderboard::for(2027, Season::query()->where('year', 2027)->first()),
            'more' => Leaderboard::url(2027),
        ]);

        $this->assertStringContainsString('aria-label="Podium"', $html);
        $this->assertSame(collect($drivers)->take(5)->pluck('id')->all(), $this->rowOrder($html));
        $this->assertStringContainsString('Full leaderboard →', $html);
    }

    /**
     * Drivers in seats of the 2027 team, numbered from 1.
     *
     * @param  list<string>  $nicknames
     * @return list<Driver>
     */
    private function grid(array $nicknames): array
    {
        return array_map(fn (string $nickname, int $index): Driver => $this->racer($nickname, $this->team, $index + 1), $nicknames, array_keys($nicknames));
    }

    /**
     * Standings with explicit places, for shared ones.
     *
     * @param  array<int, array{0: float|int, 1: int}>  $rows  Driver id => [points, position]
     */
    private function standings(Round $round, array $rows): void
    {
        foreach ($rows as $driverId => [$points, $position]) {
            OofscoreStanding::factory()->create([
                'season_id' => $round->season_id,
                'round_id' => $round->id,
                'driver_id' => $driverId,
                'points' => $points,
                'position' => $position,
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private function rowOrder(string $content): array
    {
        preg_match_all('/data-leaderboard-row="(\d+)"/', $content, $matches);

        return array_map('intval', $matches[1]);
    }

    /**
     * Each row's markup, by driver id.
     *
     * @return array<int, string>
     */
    private function rows(string $content): array
    {
        preg_match_all('/data-leaderboard-row="(\d+)">(.*?)<\/li>/s', $content, $matches, PREG_SET_ORDER);

        return collect($matches)->mapWithKeys(fn (array $match): array => [(int) $match[1] => $match[2]])->all();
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
