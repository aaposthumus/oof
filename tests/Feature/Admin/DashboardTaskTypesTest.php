<?php

namespace Tests\Feature\Admin;

use App\Enums\EvolutionStatus;
use App\Enums\OpenF1MatchStatus;
use App\Enums\SessionType;
use App\Enums\TyreSuggestionStatus;
use App\Filament\Tasks\DashboardTask;
use App\Filament\Tasks\TaskList;
use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\ClassicRace;
use App\Models\DashboardTaskDismissal;
use App\Models\Driver;
use App\Models\DriverNickname;
use App\Models\HistoricMoment;
use App\Models\MomentCandidate;
use App\Models\MomentSensitivity;
use App\Models\NicknameEvolution;
use App\Models\OpenF1Meeting;
use App\Models\Round;
use App\Models\Season;
use App\Models\SeasonDriver;
use App\Models\SeasonTeam;
use App\Models\TyreNomination;
use App\Models\TyreNominationSuggestion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Concerns\BuildsSessions;
use Tests\TestCase;

/**
 * Every dashboard task type: due, done, and hidden by a snooze or a
 * dismissal. Today is Monday 7 December 2026.
 */
class DashboardTaskTypesTest extends TestCase
{
    use BuildsSessions, LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-07 12:00:00'));
    }

    /**
     * @return Collection<int, DashboardTask>
     */
    private function open(string $type): Collection
    {
        return app(TaskList::class)->tasks(CarbonImmutable::now())->where('type', $type)->values();
    }

    /**
     * Snooze it to next week when the type cannot be dismissed.
     */
    private function hide(string $type, string $subjectKey): void
    {
        $canDismiss = app(TaskList::class)->type($type)->canDismiss();

        app(TaskList::class)->hide($type, $subjectKey, $canDismiss ? null : CarbonImmutable::parse('2026-12-14'), 'Checked.', null);
    }

    private function assertOnlyTask(string $type, string $subjectKey, string $reason): DashboardTask
    {
        $tasks = $this->open($type);

        $this->assertCount(1, $tasks);
        $this->assertSame($subjectKey, $tasks[0]->subjectKey);
        $this->assertSame($reason, $tasks[0]->reason);

        return $tasks[0];
    }

    private function upcomingRound(): Round
    {
        return $this->round(2026, 24, ['name' => 'Abu Dhabi Grand Prix', 'date' => '2026-12-13']);
    }

    // Tyre nominations

    public function test_tyre_nominations_are_due_for_a_round_within_seven_days(): void
    {
        $round = $this->upcomingRound();
        $this->round(2026, 25, ['date' => '2026-12-20']);

        $task = $this->assertOnlyTask('tyre_nominations', "round:{$round->id}", '2026 Abu Dhabi GP: tyre nominations missing, race on 13 Dec');
        $this->assertSame('2026-12-11', $task->dueOn->toDateString());
        $this->assertStringEndsWith("/tyre-nominations/create?round={$round->id}", $task->url);
    }

    public function test_tyre_nominations_are_done_once_entered(): void
    {
        TyreNomination::factory()->manual()->for($this->upcomingRound())->create();

        $this->assertCount(0, $this->open('tyre_nominations'));
    }

    public function test_tyre_nominations_can_be_dismissed(): void
    {
        $round = $this->upcomingRound();
        $this->hide('tyre_nominations', "round:{$round->id}");

        $this->assertCount(0, $this->open('tyre_nominations'));
    }

    public function test_tyre_nominations_are_not_asked_before_2023(): void
    {
        $this->round(2022, 5, ['date' => '2022-05-08']);

        $this->assertCount(0, $this->open('tyre_nominations'));
    }

    // Pirelli tyre suggestions

    public function test_an_open_tyre_suggestion_is_due(): void
    {
        $suggestion = TyreNominationSuggestion::factory()->for($this->upcomingRound())->create(['hard' => 3, 'medium' => 4, 'soft' => 5]);

        $this->assertOnlyTask('tyre_suggestion', "suggestion:{$suggestion->id}", '2026 Abu Dhabi GP: Pirelli says C3 / C4 / C5 (Pending)');
    }

    public function test_a_decided_tyre_suggestion_is_done(): void
    {
        TyreNominationSuggestion::factory()->for($this->upcomingRound())->create(['status' => TyreSuggestionStatus::Confirmed]);

        $this->assertCount(0, $this->open('tyre_suggestion'));
    }

    public function test_a_tyre_suggestion_can_be_snoozed(): void
    {
        $suggestion = TyreNominationSuggestion::factory()->for($this->upcomingRound())->create();
        $this->hide('tyre_suggestion', "suggestion:{$suggestion->id}");

        $this->assertCount(0, $this->open('tyre_suggestion'));
    }

    // Built Different

    private function redFlagWeekend(string $date = '2026-11-29'): Round
    {
        $round = $this->round(2026, 23, ['name' => 'Qatar Grand Prix', 'date' => $date]);
        $this->message($this->raceSession(SessionType::Race, $round), 'RED FLAG');
        $this->message($this->raceSession(SessionType::Practice1, $round), 'MEDICAL CAR DEPLOYED');

        return $round;
    }

    public function test_built_different_is_due_after_a_weekend_with_a_red_flag_or_the_medical_car(): void
    {
        $round = $this->redFlagWeekend();
        $quiet = $this->round(2026, 22, ['date' => '2026-11-22']);
        $this->message($this->raceSession(SessionType::Race, $quiet), 'YELLOW IN TRACK SECTOR 4');

        $task = $this->assertOnlyTask('built_different', "round:{$round->id}", '2026 Qatar GP: red flag in Race, medical car in FP1, no Built Different decision yet');
        $this->assertSame('2026-12-01', $task->dueOn->toDateString());
    }

    public function test_built_different_is_not_due_before_weekends_from_or_on_race_day(): void
    {
        $this->redFlagWeekend('2026-12-07');
        config(['dashboard_tasks.weekends_from' => '2026-12-01']);
        $this->round(2026, 20, ['date' => '2026-11-08']);

        $this->assertCount(0, $this->open('built_different'));
    }

    public function test_built_different_is_done_once_awarded(): void
    {
        $this->catalogue();
        $round = $this->redFlagWeekend();
        $entry = $this->car($round->raceSessions()->where('type', SessionType::Race)->sole(), 1);

        AchievementAward::awardByHand(Achievement::query()->where('key', 'built_different')->sole(), $entry, User::factory()->create(), 'Confirmed OK the next day.');

        $this->assertCount(0, $this->open('built_different'));
    }

    public function test_built_different_can_be_dismissed_as_not_needed(): void
    {
        $round = $this->redFlagWeekend();
        $this->hide('built_different', "round:{$round->id}");

        $this->assertCount(0, $this->open('built_different'));
        $this->assertSame('Checked.', DashboardTaskDismissal::query()->sole()->reason);
    }

    // Fastest Food

    private function finishedSeason(int $year = 2025): Season
    {
        $this->catalogue();

        return $this->round($year, 24, ['date' => "{$year}-12-07"])->season;
    }

    public function test_fastest_food_is_due_for_a_finished_season_without_one(): void
    {
        $season = $this->finishedSeason();
        $this->round(2026, 24, ['date' => '2026-12-13']);

        $task = $this->assertOnlyTask('fastest_food', 'season:2025', '2025: season over on 7 Dec, no Fastest Food award (DHL Fastest Pit Stop Award)');
        $this->assertSame('2025-12-14', $task->dueOn->toDateString());
        $this->assertStringEndsWith("/seasons/{$season->id}", $task->url);
    }

    public function test_fastest_food_is_done_once_awarded(): void
    {
        $season = $this->finishedSeason();
        $team = SeasonTeam::factory()->create(['season_id' => $season->id]);

        AchievementAward::awardSeasonByHand(Achievement::query()->where('key', 'fastest_food')->sole(), $team, User::factory()->create(), '1.91 s');

        $this->assertCount(0, $this->open('fastest_food'));
    }

    public function test_fastest_food_can_be_snoozed_until_the_dhl_award_is_out(): void
    {
        $this->finishedSeason();
        $this->hide('fastest_food', 'season:2025');

        $this->assertCount(0, $this->open('fastest_food'));
    }

    public function test_fastest_food_is_not_asked_before_the_oofies(): void
    {
        $this->finishedSeason(2022);

        $this->assertCount(0, $this->open('fastest_food'));
    }

    // Closing a season

    public function test_closing_is_due_for_a_finished_season(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06']);

        $task = $this->assertOnlyTask('close_season', 'season:2026', '2026: season over on 6 Dec 2026, OOFscore not closed yet');
        $this->assertSame('2026-12-20', $task->dueOn->toDateString());
        $this->assertSame('php artisan oof:oofscore:close 2026', $task->command);
    }

    public function test_closing_is_done_once_closed(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06'])->season->update(['oofscore_closed_at' => now()]);

        $this->assertCount(0, $this->open('close_season'));
    }

    public function test_closing_can_be_snoozed(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06']);
        $this->hide('close_season', 'season:2026');

        $this->assertCount(0, $this->open('close_season'));
    }

    // Pending awards

    private function pendingAward(string $createdAt): AchievementAward
    {
        $award = AchievementAward::factory()->pending()->create(['race_session_id' => $this->raceSession(SessionType::Race, $this->round(2026, 23, ['name' => 'Qatar Grand Prix', 'date' => '2026-11-29']))->id]);
        $award->forceFill(['created_at' => $createdAt])->save();

        return $award;
    }

    public function test_pending_awards_are_due_after_24_hours(): void
    {
        $award = $this->pendingAward('2026-12-06 10:00:00');

        $task = $this->assertOnlyTask('pending_awards', "round:{$award->round_id}", '2026 Qatar GP: 1 pending award, oldest from 6 Dec 10:00');
        $this->assertSame('2026-12-07', $task->dueOn->toDateString());
    }

    public function test_pending_awards_are_not_due_within_24_hours(): void
    {
        $this->pendingAward('2026-12-06 13:00:00');

        $this->assertCount(0, $this->open('pending_awards'));
    }

    public function test_pending_awards_are_done_once_decided(): void
    {
        $this->pendingAward('2026-12-06 10:00:00')->update(['status' => 'final']);

        $this->assertCount(0, $this->open('pending_awards'));
    }

    public function test_pending_awards_can_be_snoozed(): void
    {
        $award = $this->pendingAward('2026-12-06 10:00:00');
        $this->hide('pending_awards', "round:{$award->round_id}");

        $this->assertCount(0, $this->open('pending_awards'));
    }

    // Sensitivity proposals

    public function test_a_proposed_sensitivity_is_due(): void
    {
        $sensitivity = MomentSensitivity::factory()->proposal()->for($this->round(2026, 23, ['name' => 'Qatar Grand Prix']))->create(['note' => 'Heavy crash, lap 12.']);
        MomentSensitivity::factory()->create();

        $this->assertOnlyTask('sensitivity_proposal', "sensitivity:{$sensitivity->id}", '2026 Qatar GP: the engine proposed a sensitive weekend (Heavy crash, lap 12.)');
    }

    public function test_a_confirmed_or_dismissed_proposal_is_done(): void
    {
        MomentSensitivity::factory()->proposal()->create()->confirm();
        MomentSensitivity::factory()->proposal()->create()->dismiss();

        $this->assertCount(0, $this->open('sensitivity_proposal'));
    }

    public function test_a_proposed_sensitivity_can_be_snoozed(): void
    {
        $sensitivity = MomentSensitivity::factory()->proposal()->create();
        $this->hide('sensitivity_proposal', "sensitivity:{$sensitivity->id}");

        $this->assertCount(0, $this->open('sensitivity_proposal'));
    }

    // Candidates of the week

    private function candidateOn(string $date, string $status = 'new'): MomentCandidate
    {
        return MomentCandidate::factory()->create(['round_id' => Round::factory()->create(['date' => $date])->id, 'status' => $status]);
    }

    public function test_candidates_of_this_week_and_the_coming_one_are_due(): void
    {
        $this->candidateOn('1990-12-09');
        $this->candidateOn('1985-12-10');
        $this->candidateOn('2001-12-16');
        $this->candidateOn('2001-12-25');

        $tasks = $this->open('week_review');

        $this->assertSame(['week:12-07', 'week:12-14'], $tasks->pluck('subjectKey')->all());
        $this->assertSame('7 Dec to 13 Dec: 2 candidates not reviewed', $tasks[0]->reason);
        $this->assertSame('14 Dec to 20 Dec: 1 candidate not reviewed', $tasks[1]->reason);
        $this->assertStringEndsWith('/this-week?week=2026-12-14', $tasks[1]->url);
    }

    public function test_candidates_of_the_week_are_done_once_reviewed(): void
    {
        $this->candidateOn('1990-12-09', 'accepted');
        $this->candidateOn('1990-12-10', 'rejected');

        $this->assertCount(0, $this->open('week_review'));
    }

    public function test_candidates_of_the_week_can_be_snoozed(): void
    {
        $this->candidateOn('1990-12-09');
        $this->hide('week_review', 'week:12-07');

        $this->assertCount(0, $this->open('week_review'));
    }

    // Unverified stories

    public function test_an_unverified_story_is_due(): void
    {
        $moment = HistoricMoment::factory()->create(['title' => 'Six cars at Indianapolis', 'drafted_at' => '2026-12-01 09:00:00', 'drafted_by_model' => 'claude-opus-5-5']);
        HistoricMoment::factory()->create(['story' => '']);

        $task = $this->assertOnlyTask('unverified_story', "moment:{$moment->id}", 'Six cars at Indianapolis: story drafted by Claude on 1 Dec, not verified');
        $this->assertSame('2026-12-04', $task->dueOn->toDateString());
    }

    public function test_a_verified_story_is_done(): void
    {
        HistoricMoment::factory()->verified()->create();

        $this->assertCount(0, $this->open('unverified_story'));
    }

    public function test_an_unverified_story_can_be_snoozed(): void
    {
        $moment = HistoricMoment::factory()->create();
        $this->hide('unverified_story', "moment:{$moment->id}");

        $this->assertCount(0, $this->open('unverified_story'));
    }

    // Nickname evolutions

    public function test_a_proposed_nickname_evolution_is_due(): void
    {
        $evolution = NicknameEvolution::factory()->create();

        $task = $this->assertOnlyTask('nickname_evolution', "evolution:{$evolution->id}", "{$evolution->from->nickname} to {$evolution->to->nickname}: First podium in 2027");
        $this->assertSame('2026-12-14', $task->dueOn->toDateString());
    }

    public function test_a_decided_nickname_evolution_is_done(): void
    {
        NicknameEvolution::factory()->create(['status' => EvolutionStatus::Dismissed]);

        $this->assertCount(0, $this->open('nickname_evolution'));
    }

    public function test_a_nickname_evolution_can_be_snoozed(): void
    {
        $evolution = NicknameEvolution::factory()->create();
        $this->hide('nickname_evolution', "evolution:{$evolution->id}");

        $this->assertCount(0, $this->open('nickname_evolution'));
    }

    // OOF Classics

    public function test_a_classic_to_pick_is_due_in_the_off_season(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06']);

        $task = $this->assertOnlyTask('classics_pick', 'season:2026', 'Off-season after 2026: no race picked for the next Classics post');
        $this->assertSame('2026-12-13', $task->dueOn->toDateString());
    }

    public function test_no_classic_is_asked_during_the_season(): void
    {
        $this->round(2026, 22, ['date' => '2026-11-29']);
        $this->round(2026, 23, ['date' => '2026-12-13']);

        $this->assertCount(0, $this->open('classics_pick'));
    }

    public function test_a_classic_to_pick_is_done_while_one_is_picked(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06']);
        ClassicRace::factory()->picked()->create();

        $this->assertCount(0, $this->open('classics_pick'));
    }

    public function test_a_classic_to_pick_can_be_dismissed_for_the_winter(): void
    {
        $this->round(2026, 23, ['date' => '2026-12-06']);
        $this->hide('classics_pick', 'season:2026');

        $this->assertCount(0, $this->open('classics_pick'));
    }

    // Drivers without a nickname

    private function rosterDriver(int $year = 2027): Driver
    {
        $season = Season::firstOrCreate(['year' => $year]);
        $this->round($year, 1, ['date' => "{$year}-03-14"]);
        $driver = Driver::factory()->create(['given_name' => 'Ada', 'family_name' => 'Apex']);
        SeasonDriver::query()->create(['season_id' => $season->id, 'driver_id' => $driver->id, 'season_team_id' => SeasonTeam::factory()->create(['season_id' => $season->id])->id, 'role' => 'race_driver', 'first_round_number' => 1]);

        return $driver;
    }

    public function test_a_race_driver_without_a_nickname_is_due(): void
    {
        $driver = $this->rosterDriver();
        $this->rosterDriver(2025);

        $task = $this->assertOnlyTask('driver_nickname', "driver:{$driver->id}:2027", 'Ada Apex: race driver in 2027 without a nickname');
        $this->assertSame('2027-03-07', $task->dueOn->toDateString());
    }

    public function test_a_race_driver_with_a_draft_nickname_is_done(): void
    {
        DriverNickname::factory()->create(['driver_id' => $this->rosterDriver()->id]);

        $this->assertCount(0, $this->open('driver_nickname'));
    }

    public function test_a_missing_nickname_can_be_dismissed_for_a_stand_in(): void
    {
        $driver = $this->rosterDriver();
        $this->hide('driver_nickname', "driver:{$driver->id}:2027");

        $this->assertCount(0, $this->open('driver_nickname'));
    }

    // OpenF1 meetings

    public function test_an_unmatched_openf1_meeting_is_due(): void
    {
        $meeting = OpenF1Meeting::factory()->create(['match_note' => 'No round on this date.']);

        $task = $this->assertOnlyTask('openf1_match', "meeting:{$meeting->meeting_key}", '2026 British Grand Prix: unmatched (No round on this date.)');
        $this->assertNull($task->url);
        $this->assertSame('php artisan oof:status', $task->command);
    }

    public function test_a_matched_openf1_meeting_is_done(): void
    {
        OpenF1Meeting::factory()->create(['match_status' => OpenF1MatchStatus::Matched]);

        $this->assertCount(0, $this->open('openf1_match'));
    }

    public function test_an_unmatched_openf1_meeting_can_be_dismissed(): void
    {
        $meeting = OpenF1Meeting::factory()->create();
        $this->hide('openf1_match', "meeting:{$meeting->meeting_key}");

        $this->assertCount(0, $this->open('openf1_match'));
    }
}
