<?php

namespace Tests\Feature\History;

use App\Enums\AchievementSide;
use App\Enums\AwardStatus;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\Concerns\BuildsOofies;
use Tests\TestCase;

/**
 * The History page: one row per season from the current one back to
 * 2023, with its OOFscore Champion, Creature of Habit and Morning Person,
 * and links to the season's pages that exist.
 */
class HistoryPageTest extends TestCase
{
    use BuildsCast;
    use BuildsOofies;
    use LazilyRefreshDatabase;

    /**
     * @var array<int, SeasonTeam>
     */
    private array $teams = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->travelTo('2027-06-01 12:00:00');

        foreach ([2025, 2026, 2027] as $year) {
            $this->teams[$year] = $this->team($year, 'rb', '#2c3a66');
        }
    }

    public function test_history_stays_hidden_until_the_site_is_live(): void
    {
        config(['oof.pages_visible' => false, 'oof.site_live' => false]);

        $this->get('/history')->assertRedirect('/');
    }

    public function test_history_is_one_page_marked_in_the_menu(): void
    {
        $this->get('/history')->assertOk()
            ->assertSee('<title>History · OOF!</title>', false)
            ->assertSeeInOrder(['site-header__link is-active', 'data-history-toggle'], false)
            ->assertSeeInOrder(['site-header__dropdown-link is-active', 'aria-current="page"', 'History</a>'], false);

        $this->get('/history/2025')->assertNotFound();
        $this->assertSame(url('/history'), route('history'));
    }

    public function test_one_row_per_season_from_the_current_one_back_to_2023(): void
    {
        Season::query()->firstOrCreate(['year' => 2022]);

        $content = $this->get('/history')->assertOk()->getContent();

        preg_match_all('/data-history-season="(\d+)"/', $content, $matches);
        $this->assertSame(['2027', '2026', '2025', '2024', '2023'], $matches[1]);
    }

    public function test_a_row_shows_the_champion_creature_of_habit_and_morning_person_with_every_tie(): void
    {
        $champion = $this->racer('Anchor', $this->teams[2026], 7);
        $winner = $this->racer('Biscuit', $this->teams[2026], 16);
        $poleman = $this->racer('Crumple', $this->teams[2026], 22);
        $pending = $this->racer('Dogear', $this->teams[2026], 33);
        $this->unlock(['oofscore_champion', 'creature_of_habit', 'morning_person']);

        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $champion, '1970 points');
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $winner, '10 wins');
        $this->oofieAward($this->oofie('morning_person', AchievementSide::Glory), 2026, $winner, '7 poles');
        $this->oofieAward($this->oofie('morning_person', AchievementSide::Glory), 2026, $poleman, '7 poles');
        $this->oofieAward($this->oofie('morning_person', AchievementSide::Glory), 2026, $pending, '7 poles', ['status' => AwardStatus::Pending]);
        $this->oofieAward($this->oofie('homebody', AchievementSide::Oof), 2026, $pending, '7 retirements');

        $row = $this->row($this->get('/history')->assertOk()->getContent(), 2026);

        $this->assertSeeInHtmlOrder([
            'href="'.url('/cast/anchor/2026').'"', 'Anchor', 'Oofscore Champion · 1970 OOFscore points',
            'href="'.url('/cast/biscuit/2026').'"', 'Biscuit', 'Creature Of Habit · 10 wins',
            'Biscuit', 'Morning Person · 7 poles',
            'Crumple', 'Morning Person · 7 poles',
        ], $row);
        $this->assertStringNotContainsString('Dogear', $row);
    }

    public function test_an_archive_oofie_not_won_in_the_current_season_shows_as_a_lock(): void
    {
        $this->oofieAward($this->oofie('creature_of_habit', AchievementSide::Glory), 2026, $this->racer('Biscuit', $this->teams[2026], 16), '10 wins');

        $row = $this->row($this->get('/history')->assertOk()->getContent(), 2026);

        $this->assertStringContainsString('data-history-oofie="locked"', $row);
        $this->assertStringContainsString('Locked until it&#039;s earned this season', $row);
        $this->assertStringNotContainsString('Biscuit', $row);
        $this->assertStringNotContainsString('Creature Of Habit', $row);
    }

    public function test_seasons_are_full_width_bands_alternating_from_the_page_background_with_plain_text_links(): void
    {
        $content = $this->get('/history')->assertOk()->getContent();

        preg_match_all('/<div class="(race-sessions history-season[^"]*)">/', $content, $matches);

        $this->assertSame(
            ['race-sessions history-season', 'race-sessions history-season history-season--band', 'race-sessions history-season', 'race-sessions history-season history-season--band', 'race-sessions history-season'],
            $matches[1],
        );
        $this->assertStringNotContainsString('leaderboard-tabs', $content);
    }

    public function test_a_season_links_only_to_its_pages_that_exist(): void
    {
        $this->racer('Anchor', $this->teams[2026], 7);
        Round::factory()->for(Season::query()->where('year', 2026)->sole())->create(['round_number' => 1]);
        $this->oofieAward($this->oofie('homebody', AchievementSide::Oof), 2026, $this->racer('Biscuit', $this->teams[2026], 16), '7 retirements');
        Round::factory()->for(Season::query()->firstOrCreate(['year' => 2024]))->create(['round_number' => 1]);

        $content = $this->get('/history')->assertOk()->getContent();

        $this->assertSame(
            [url('/races/2026'), url('/cast/2026'), url('/leaderboard/2026'), url('/stamp-book/2026'), url('/oofies/2026')],
            $this->links($this->row($content, 2026)),
        );
        $this->assertSame([url('/races/2024')], $this->links($this->row($content, 2024)));
        $this->assertSame([], $this->links($this->row($content, 2023)));
        $this->assertStringNotContainsString('data-history-oofie', $this->row($content, 2023));
    }

    public function test_the_current_season_links_to_its_bare_urls_and_not_to_oofies_still_to_come(): void
    {
        $this->racer('Anchor', $this->teams[2027], 7);
        $this->weekend(2027, 1, '2027-03-07', 'Australian Grand Prix', 'Melbourne');

        $row = $this->row($this->get('/history')->assertOk()->getContent(), 2027);

        $this->assertSame([url('/races'), url('/cast'), url('/leaderboard'), url('/stamp-book')], $this->links($row));
        $this->assertStringNotContainsString('data-history-oofie', $row);
    }

    public function test_drivers_show_by_nickname_never_by_their_real_name(): void
    {
        $driver = $this->racer('Anchor', $this->teams[2026], 7, driver: ['given_name' => 'Realfirst', 'family_name' => 'Reallast']);
        $this->unlock(['oofscore_champion']);
        $this->oofieAward($this->oofie('oofscore_champion', AchievementSide::Oof), 2026, $driver, '900 points');

        $content = $this->get('/history')->assertOk()->getContent();

        $this->assertStringContainsString('Anchor', $content);
        $this->assertStringNotContainsString('Realfirst', $content);
        $this->assertStringNotContainsString('Reallast', $content);
    }

    /**
     * Win these Oofies in the current season too, so the lock rule opens
     * them in the archive.
     *
     * @param  list<string>  $keys
     */
    private function unlock(array $keys): void
    {
        foreach ($keys as $key) {
            $side = $key === 'oofscore_champion' ? AchievementSide::Oof : AchievementSide::Glory;
            $this->oofieAward($this->oofie($key, $side), 2027, $this->racer(null, $this->teams[2027], 90), null);
        }
    }

    private function row(string $content, int $year): string
    {
        $start = strpos($content, 'data-history-season="'.$year.'"');
        $this->assertNotFalse($start, "Missing season: {$year}");

        return substr($content, $start, strpos($content, '</section>', $start) - $start);
    }

    /**
     * @return list<string>
     */
    private function links(string $row): array
    {
        preg_match_all('/<a href="([^"]+)" class="race-link"/', $row, $matches);

        return $matches[1];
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
