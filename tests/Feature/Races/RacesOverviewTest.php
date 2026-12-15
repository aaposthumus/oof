<?php

namespace Tests\Feature\Races;

use App\Enums\SessionType;
use App\Models\Achievement;
use App\Models\Round;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsRaceWeekends;
use Tests\TestCase;

class RacesOverviewTest extends TestCase
{
    use BuildsRaceWeekends;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Australia');
        $this->weekend(2027, 2, '2027-03-28', 'Chinese Grand Prix', 'China');
        $this->weekend(2027, 3, '2027-04-11', 'Japanese Grand Prix', 'Japan');
    }

    public function test_before_round_one_only_next_up_and_still_to_come(): void
    {
        $this->travelTo('2027-03-01 10:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('Races · </span>0 of 3 done', false);
        $response->assertSee('data-races-top="upcoming"', false);
        $response->assertSee('data-lights-out="2027-03-14T13:00:00Z"', false);
        $response->assertSeeInOrder(['Next up', 'Australia', 'Still to come', 'China', 'Japan']);
        $response->assertDontSee('races-finished-title', false);
        $this->assertSame([2, 3], $this->toComeRounds($response));
    }

    public function test_between_weekends_next_up_then_finished_newest_first_then_still_to_come(): void
    {
        $this->travelTo('2027-03-30 10:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('Races · </span>2 of 3 done', false);
        $response->assertSee('data-races-top="upcoming"', false);
        $response->assertSee('data-lights-out="2027-04-11T13:00:00Z"', false);
        $response->assertSeeInOrder(['Next up', 'Japan', 'Finished', 'China', 'Australia']);
        $response->assertDontSee('Still to come');
    }

    public function test_until_the_first_session_the_top_spot_is_next_up(): void
    {
        $this->travelTo('2027-03-26 11:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('data-races-top="upcoming"', false);
        $response->assertSeeInOrder(['Next up', 'China', 'Finished', 'Australia', 'Still to come', 'Japan']);
    }

    public function test_from_the_first_session_the_top_spot_is_this_weekend(): void
    {
        $achievement = Achievement::factory()->create();
        $round = Round::query()->where('round_number', 2)->firstOrFail();
        $this->stampFor($achievement, $round, SessionType::Practice1);
        $this->travelTo('2027-03-27 12:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('data-races-top="underway"', false);
        $response->assertSee('This weekend · China');
        $response->assertSee('Practice ✓');
        $response->assertSee('Qualifying · today');
        $response->assertSee('Race · Sunday');
        $response->assertSee('<span class="top-card__count-value">1</span>', false);
        $response->assertSee('href="'.route('races.show', [2027, 'chinese']).'" class="top-card__button"', false);
        $response->assertDontSee('data-lights-out=', false);
        $response->assertSeeInOrder(['This weekend', 'Finished', 'Australia', 'Still to come', 'Japan']);
    }

    public function test_after_the_race_the_round_is_finished_and_next_up_moves_on(): void
    {
        $this->travelTo('2027-03-28 16:30:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('data-races-top="upcoming"', false);
        $response->assertSeeInOrder(['Next up', 'Japan', 'Finished', 'China', 'Australia']);
    }

    public function test_after_the_final_round_there_is_no_next_up(): void
    {
        $this->travelTo('2027-05-01 10:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('Races · </span>3 of 3 done', false);
        $response->assertDontSee('data-races-top', false);
        $response->assertDontSee('Next up');
        $response->assertDontSee('Still to come');
        $response->assertSeeInOrder(['Finished', 'rounds 1 to 3', 'Japan', 'China', 'Australia']);
    }

    public function test_finished_polaroid_shows_round_date_stamp_count_and_stamp_of_the_weekend(): void
    {
        $achievement = Achievement::factory()->create(['name' => 'Sideways Saturday']);
        $round = Round::query()->where('round_number', 1)->firstOrFail();
        $this->stampFor($achievement, $round);
        $this->stampFor($achievement, $round);
        $this->travelTo('2027-03-20 10:00:00');

        $response = $this->get('/races')->assertOk();

        $response->assertSee('href="'.route('races.show', [2027, 'australian']).'" class="polaroid"', false);
        $response->assertSee('14 Mar · <strong>2</strong> stamps', false);
        $response->assertSee('title="Stamp of the weekend: Sideways Saturday"', false);
    }

    public function test_headline_and_intro_come_from_the_season_config(): void
    {
        config(['races.seasons.2027' => ['headline' => 'A headline from config', 'intro' => 'An intro from config.']]);

        $this->get('/races')->assertSee('A headline from config')->assertSee('An intro from config.');
    }

    public function test_season_without_a_calendar_says_so(): void
    {
        $this->get('/races/2026')->assertOk()->assertSee("The 2026 calendar isn't in yet. Check back soon.", false);
    }

    /**
     * @return list<int>
     */
    private function toComeRounds(TestResponse $response): array
    {
        preg_match_all('/class="to-come__card" data-round="(\d+)"/', $response->getContent(), $matches);

        return array_map('intval', $matches[1]);
    }
}
