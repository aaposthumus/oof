<?php

namespace Tests\Feature\Races;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Support\Headlines\HeadlineMentions;
use App\Support\Races\RaceCalendar;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

/**
 * Visitors never see a real team name: a team-earned stamp shows the
 * team's pun name, or its drivers' nicknames when it has none, on every
 * public page that shows earners.
 */
class NoRealTeamNamesTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private Round $round;

    private Achievement $pitParty;

    private Achievement $slowStop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->travelTo('2027-03-16 12:00:00');

        $ferrari = $this->namedTeam('ferrari', 'Ferrari', 'Forza Fever');
        $mercedes = $this->namedTeam('mercedes', 'Mercedes', null);
        $goldRush = $this->racer('GoldRush', $ferrari, 16);
        $anchor = $this->racer('Anchor', $ferrari, 55);
        $brakeman = $this->racer('Brakeman', $mercedes, 63);
        $pebble = $this->racer('Pebble', $mercedes, 12);

        $this->round = $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Melbourne');
        $this->pitParty = Achievement::factory()->create(['name' => 'Pit Party', 'shelf' => AchievementShelf::Glory, 'tier' => AchievementTier::Platinum]);
        $this->slowStop = Achievement::factory()->create(['name' => 'Slow Stop', 'tier' => AchievementTier::Gold]);
        $this->teamStamp($this->pitParty, $this->round, $ferrari, [$goldRush, $anchor]);
        $this->teamStamp($this->slowStop, $this->round, $mercedes, [$brakeman, $pebble], SessionType::Qualifying);
        $this->oofscores($this->round, [$brakeman->id => 10, $goldRush->id => 5]);
    }

    public function test_the_public_pages_show_pun_names_or_drivers_and_never_a_real_team_name(): void
    {
        $pages = [
            RaceCalendar::roundUrl($this->round),
            '/home',
            '/stamp-book',
            '/stamp-book/2027/'.$this->pitParty->key,
            '/stamp-book/2027/'.$this->slowStop->key,
            '/leaderboard',
        ];

        $seen = '';

        foreach ($pages as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $seen .= $html;

            $this->assertSame([], HeadlineMentions::foundAsNames($html, HeadlineMentions::teams()), "A real team name is shown on {$page}.");
        }

        $this->assertStringContainsString('Forza Fever', $seen);
        $this->assertStringContainsString('Brakeman &amp; Pebble', $seen);
    }

    public function test_the_race_page_labels_the_tiles_and_the_who_earned_it_sheet(): void
    {
        $response = $this->get(RaceCalendar::roundUrl($this->round))->assertOk();

        $response->assertSee('<span class="stamp-sheet__who">Forza Fever</span>', false);
        $response->assertSee('<span class="stamp-sheet__who">Brakeman &amp; Pebble</span>', false);
        $response->assertSee('Forza Fever</span>', false);
    }

    public function test_the_stamp_book_screen_reader_labels_use_the_pun_name(): void
    {
        $this->get('/stamp-book')->assertOk()
            ->assertSee('<span class="sr-only">Forza Fever</span>', false)
            ->assertSee('<span class="sr-only">Brakeman &amp; Pebble</span>', false);
    }

    public function test_a_new_season_team_takes_the_pun_of_its_constructors_latest_season(): void
    {
        $next = $this->team(2028, 'ferrari');

        $this->assertSame('Forza Fever', $next->refresh()->pun_name);
    }

    private function namedTeam(string $slug, string $name, ?string $punName): SeasonTeam
    {
        $seasonTeam = $this->team(2027, $slug);
        $seasonTeam->team->update(['name' => $name]);
        $seasonTeam->update(['name' => $name, 'pun_name' => $punName]);

        return $seasonTeam;
    }
}
