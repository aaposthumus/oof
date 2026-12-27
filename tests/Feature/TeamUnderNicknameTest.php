<?php

namespace Tests\Feature;

use App\Enums\AchievementShelf;
use App\Enums\AchievementSide;
use App\Models\Achievement;
use App\Models\DriverEntry;
use App\Models\SeasonTeam;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsCast;
use Tests\Concerns\BuildsOofies;
use Tests\TestCase;

/**
 * The team under a driver's nickname on the leaderboard, the race page's
 * weekend leaderboard, the Hall of Fame and Shame and the Oofies: by pun
 * name only, of the season the entry belongs to.
 */
class TeamUnderNicknameTest extends TestCase
{
    use BuildsCast;
    use BuildsOofies;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2026);
        $this->travelTo('2026-12-20 12:00:00');
    }

    public function test_leaderboard_rows_show_the_team_of_that_season(): void
    {
        $driver = $this->racer('SoftLanding', $this->punTeam(2025, 'sauber', 'Swiss Roll'), 27);
        $this->seat($driver, $this->punTeam(2026, 'audi', 'Ring Binder'), 27);

        $this->get('/leaderboard/2025')->assertOk()->assertSee('team-label__name">Swiss Roll<', false)->assertDontSee('Ring Binder')->assertDontSee('Real Sauber Team');
        $this->get('/leaderboard')->assertOk()->assertSee('team-label__name">Ring Binder<', false)->assertDontSee('Swiss Roll')->assertDontSee('Real Audi Team');
    }

    public function test_the_weekend_leaderboard_shows_the_team_raced_for(): void
    {
        $team = $this->punTeam(2026, 'audi', 'Ring Binder');
        $driver = $this->racer('SoftLanding', $team, 27);
        $round = $this->weekend(2026, 6, '2026-06-07');
        $this->stampFor(Achievement::factory()->create(), $round, driver: $driver)->driverEntry->update(['season_team_id' => $team->id]);
        $this->oofscores($round, [$driver->id => 40]);

        $content = $this->get('/races/2026/monaco')->assertOk()->assertDontSee('Real Audi Team')->getContent();

        $this->assertStringContainsString('team-label__name">Ring Binder<', Str::before(Str::after($content, 'class="leader-rows"'), '</ol>'));
    }

    public function test_hall_holders_show_the_team_of_their_season_and_career_rows_the_latest(): void
    {
        $sauber = $this->punTeam(2025, 'sauber', 'Swiss Roll');
        $driver = $this->racer('SoftLanding', $sauber, 27);
        $this->seat($driver, $this->punTeam(2026, 'audi', 'Ring Binder'), 27);
        $stamp = Achievement::factory()->create(['key' => 'clipped_wings', 'shelf' => AchievementShelf::Oof]);
        $this->stampFor($stamp, $this->weekend(2025, 22, '2025-11-30'), driver: $driver)->driverEntry->update(['season_team_id' => $sauber->id]);
        $this->stampFor($stamp, $this->weekend(2026, 22, '2026-11-29'), driver: $driver);

        $content = $this->get('/hall-of-fame-and-shame')->assertOk()->assertDontSee('Real Sauber Team')->assertDontSee('Real Audi Team')->getContent();

        $holder = Str::before(Str::after($content, 'data-rare-holder="2025"'), '</a>');
        $this->assertStringContainsString('team-label__name">Swiss Roll<', $holder);

        $ranking = Str::before(Str::after($content, 'data-hall="shame-stamps"'), '</section>');
        $this->assertStringContainsString('team-label__name">Ring Binder<', $ranking);
        $this->assertStringNotContainsString('Swiss Roll', $ranking);
    }

    public function test_oofie_winners_show_the_team_of_that_season(): void
    {
        $sauber = $this->punTeam(2025, 'sauber', 'Swiss Roll');
        $driver = $this->racer('SoftLanding', $sauber, 27);
        $this->seat($driver, $this->punTeam(2026, 'audi', 'Ring Binder'), 27);
        $oofie = $this->oofie('morning_person', AchievementSide::Glory);
        $entry = DriverEntry::factory()->create(['driver_id' => $driver->id, 'season_team_id' => $sauber->id, 'car_number' => 27]);
        $this->oofieAward($oofie, 2025, $driver, attributes: ['driver_entry_id' => $entry->id]);
        $this->oofieAward($oofie, 2026, $driver);

        $this->get('/oofies/2025')
            ->assertOk()
            ->assertSee('team-label__name">Swiss Roll<', false)
            ->assertSee('Morning Person')
            ->assertDontSee('Ring Binder')
            ->assertDontSee('Real Sauber Team');
    }

    public function test_a_team_without_a_pun_name_adds_nothing(): void
    {
        $this->racer('SoftLanding', $this->punTeam(2026, 'audi', null), 27);

        $this->get('/leaderboard')->assertOk()->assertDontSee('team-label', false)->assertDontSee('Real Audi Team');
    }

    private function punTeam(int $year, string $slug, ?string $punName): SeasonTeam
    {
        $team = $this->team($year, $slug);
        $team->update(['name' => 'Real '.ucfirst($slug).' Team', 'pun_name' => $punName]);

        return $team;
    }
}
