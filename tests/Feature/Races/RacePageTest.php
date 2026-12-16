<?php

namespace Tests\Feature\Races;

use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\DriverEntry;
use App\Models\DriverNickname;
use App\Models\OofscoreStanding;
use App\Models\Round;
use App\Models\SeasonTeam;
use App\Support\TeamColour;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class RacePageTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    private Round $monaco;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->weekend(2027, 7, '2027-05-16', 'Emilia Romagna Grand Prix', 'Emilia Romagna');
        $this->monaco = $this->weekend(2027, 8, '2027-05-30');
        $this->weekend(2027, 9, '2027-06-13', 'Spanish Grand Prix', 'Spain');
    }

    public function test_hero_shows_round_dates_and_the_neighbouring_rounds(): void
    {
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<h1 class="race-hero__title">Monaco</h1>', false);
        $response->assertSee('28–30 May 2027');
        $response->assertSee('href="'.route('races.show', [2027, 'emilia-romagna']).'" class="race-nav__link race-nav__link--previous" rel="prev"', false);
        $response->assertSee('href="'.route('races.show', [2027, 'spanish']).'" class="race-nav__link race-nav__link--next" rel="next"', false);
        $response->assertDontSee('data-race-story', false);
    }

    public function test_facts_line_counts_stamps_per_session_and_names_the_stamp_of_the_weekend_earner(): void
    {
        $driver = Driver::factory()->create();
        DriverNickname::factory()->for($driver)->create(['nickname' => 'GoldRush']);
        $bronze = Achievement::factory()->create(['tier' => AchievementTier::Bronze]);
        $gold = Achievement::factory()->create(['tier' => AchievementTier::Gold]);
        $this->stampFor($bronze, $this->monaco, SessionType::Qualifying);
        $this->stampFor($bronze, $this->monaco, SessionType::Qualifying);
        $this->stampFor($bronze, $this->monaco, SessionType::Qualifying);
        $this->stampFor($gold, $this->monaco, SessionType::Race, $driver);
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('4 stamps, 4 drivers.');
        $response->assertSee('No stamps in practice, 3 in qualifying and 1 in the race. GoldRush earned the stamp of the weekend.');
        $response->assertSee('No stamps in this session.');
        $response->assertSee('<span class="stamp-tile__total">×3</span>', false);
    }

    public function test_before_the_weekend_only_round_dates_and_lights_out_show(): void
    {
        $this->travelTo('2027-05-20');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('Round 8 · 28–30 May 2027 · lights out');
        $response->assertSee('datetime="2027-05-30T13:00:00Z"', false);
        $response->assertDontSee('race-hero__facts-headline', false);
        $response->assertDontSee('Stamp of the weekend');
        $response->assertSee('Still to come.');
    }

    public function test_during_the_weekend_facts_fill_in_as_sessions_finish(): void
    {
        $this->stampFor(Achievement::factory()->create(), $this->monaco, SessionType::Practice1);
        $this->travelTo('2027-05-29 10:00:00');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('1 stamp, 1 driver.');
        $response->assertSee('1 stamp in practice.');
        $response->assertSee('Round 8 · 28–30 May 2027 · lights out');
        $response->assertDontSee('Stamp of the weekend');
    }

    public function test_only_final_stamps_appear(): void
    {
        $achievement = Achievement::factory()->create(['name' => 'Still Being Reviewed']);
        $this->stampFor($achievement, $this->monaco, attributes: ['status' => AwardStatus::Pending]);
        $this->travelTo('2027-06-01');

        $this->get('/races/2027/monaco')->assertOk()->assertDontSee('Still Being Reviewed')->assertSee('No stamps this weekend.');
    }

    public function test_tile_caps_headshots_at_three_and_counts_a_driver_twice(): void
    {
        $achievement = Achievement::factory()->create(['name' => 'Kerb Hopper']);
        $twice = Driver::factory()->create();
        $this->stampFor($achievement, $this->monaco, driver: $twice);
        $this->stampFor($achievement, $this->monaco, driver: $twice);
        foreach (range(1, 4) as $ignored) {
            $this->stampFor($achievement, $this->monaco);
        }
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<span class="stamp-tile__total">×6</span>', false);
        $response->assertSee('<span class="headshot__times">×2</span>', false);
        $response->assertSee('<span class="stamp-tile__more">+2</span>', false);
        $this->assertSame(3, substr_count($response->getContent(), 'class="stamp-tile__earner"'));
    }

    public function test_overlay_entry_lists_every_earning_with_session_and_lap(): void
    {
        $achievement = Achievement::factory()->create(['name' => 'Wide At Turn Four']);
        $this->stampFor($achievement, $this->monaco, attributes: ['evidence' => ['source' => 'race_control', 'messages' => [['lap' => 40, 'message' => 'CAR 1 TRACK LIMITS AT TURN 4']]]]);
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<template id="stamp-race-'.$achievement->key.'">', false);
        $response->assertSee('Lap 40 · Turn 4');
        $response->assertSee('data-stamp-overlay', false);
    }

    public function test_weekend_leaderboard_shows_the_top_five_by_oofscore_gained(): void
    {
        $previous = Round::query()->where('round_number', 7)->firstOrFail();
        $drivers = Driver::factory()->count(6)->create();
        foreach ($drivers as $index => $driver) {
            OofscoreStanding::factory()->create(['season_id' => $previous->season_id, 'round_id' => $previous->id, 'driver_id' => $driver->id, 'points' => 100]);
            OofscoreStanding::factory()->create(['season_id' => $this->monaco->season_id, 'round_id' => $this->monaco->id, 'driver_id' => $driver->id, 'points' => 100 + ($index + 1) * 10]);
        }
        $this->stampFor(Achievement::factory()->create(), $this->monaco);
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSeeInOrder(['Weekend leaderboard', '+60', '+50', '+40', '+30', '+20']);
        $response->assertDontSee('<span class="leader-row__points">+10</span>', false);
        $response->assertSee('Season leaderboard →');
        $response->assertSee('<a href="'.url('/leaderboard').'" class="race-link race-leaderboard__link">', false);
    }

    public function test_headshot_rings_take_the_team_colour(): void
    {
        $byHand = $this->stampFor(Achievement::factory()->create(), $this->monaco);
        $byHand->seasonTeam->update(['colour_override' => '#DC0000', 'openf1_colour' => '#ED1131']);
        $fromOpenF1 = $this->stampFor(Achievement::factory()->create(), $this->monaco);
        $fromOpenF1->seasonTeam->update(['openf1_colour' => '#00D7B6']);
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('style="--headshot-ring: #DC0000"', false);
        $response->assertSee('style="--headshot-ring: #109d88"', false);
    }

    public function test_a_near_white_team_rings_in_its_second_colour(): void
    {
        $award = $this->stampFor(Achievement::factory()->create(), $this->monaco);
        $award->seasonTeam->update(['colour_override' => '#EDF1F8', 'secondary_colour_override' => '#1E5BC6']);
        $this->travelTo('2027-06-01');

        $this->get('/races/2027/monaco')->assertOk()->assertSee('style="--headshot-ring: #1E5BC6"', false);
    }

    public function test_leaderboard_bars_take_the_team_colour_of_the_weekend(): void
    {
        $driver = Driver::factory()->create();
        $team = SeasonTeam::factory()->create(['season_id' => $this->monaco->season_id, 'colour_override' => '#FF8000', 'secondary_colour_override' => '#1A1A1A']);
        DriverEntry::factory()->for($this->sessionOf($this->monaco, SessionType::Race))->create(['driver_id' => $driver->id, 'season_team_id' => $team->id, 'car_number' => 4]);
        OofscoreStanding::factory()->create(['season_id' => $this->monaco->season_id, 'round_id' => $this->monaco->id, 'driver_id' => $driver->id, 'points' => 40]);
        $this->travelTo('2027-06-01');

        $response = $this->get('/races/2027/monaco')->assertOk();

        $response->assertSee('<li class="leader-row" style="--leader-colour: '.TeamColour::darkenTo('#FF8000', 3.0).'">', false);
    }
}
