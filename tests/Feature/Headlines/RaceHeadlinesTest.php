<?php

namespace Tests\Feature\Headlines;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Enums\SessionType;
use App\Filament\Resources\RaceHeadlines\Pages\EditRaceHeadline;
use App\Filament\Resources\RaceHeadlines\Pages\ListRaceHeadlines;
use App\Models\Achievement;
use App\Models\Driver;
use App\Models\MomentSensitivity;
use App\Models\RaceHeadline;
use App\Models\Round;
use App\Models\User;
use App\Notifications\HeadlineLive;
use App\Support\Headlines\DueHeadlines;
use App\Support\Headlines\HeadlineCheck;
use App\Support\Headlines\HeadlineFacts;
use App\Support\Headlines\HeadlineWriter;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\BuildsCast;
use Tests\TestCase;

class RaceHeadlinesTest extends TestCase
{
    use BuildsCast;
    use LazilyRefreshDatabase;

    private Round $melbourne;

    private Round $shanghai;

    private Driver $goldRush;

    private Driver $anchor;

    private Achievement $goldenLap;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racesPagesVisible(2027);
        config([
            'races.first_archive_season' => 2026,
            'admin.emails' => ['admin@example.com'],
            'services.anthropic.key' => 'test-key',
            'services.anthropic.model' => 'claude-sonnet-5-5',
            'oof.headlines.notify_to' => 'me@example.com',
        ]);
        Http::preventStrayRequests();
        Notification::fake();

        $team = $this->team(2027, 'rb');
        $this->goldRush = $this->racer('GoldRush', $team, 1, driver: ['given_name' => 'Realname', 'family_name' => 'Surnamesson']);
        $this->anchor = $this->racer('Anchor', $team, 7);
        $this->melbourne = $this->weekend(2027, 1, '2027-03-14', 'Australian Grand Prix', 'Melbourne');
        $this->shanghai = $this->weekend(2027, 2, '2027-03-28', 'Chinese Grand Prix', 'Shanghai');
        $this->goldenLap = Achievement::factory()->create(['name' => 'Golden Lap', 'shelf' => AchievementShelf::Glory, 'tier' => AchievementTier::Gold]);
        $this->stampFor($this->goldenLap, $this->melbourne, SessionType::Race, $this->goldRush);
        $this->checked($this->melbourne);
        $this->oofscores($this->melbourne, [$this->goldRush->id => 20, $this->anchor->id => 10]);
    }

    public function test_an_outcome_is_written_from_our_facts_checked_published_and_mailed(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $this->fakeClaude([['Golden glue in Melbourne', 'GoldRush took Golden Lap in the race and leads the OOFscore on 20.']]);

        $this->artisan('oof:headlines')->assertSuccessful();

        $headline = RaceHeadline::query()->sole();
        $this->assertSame(HeadlineKind::Outcome, $headline->kind);
        $this->assertSame(HeadlineStatus::Published, $headline->status);
        $this->assertSame('Golden glue in Melbourne', $headline->captionLine());
        $this->assertSame(1, $headline->attempts);
        $this->assertSame([$this->goldenLap->id], $headline->stamp_ids);
        $this->assertSame('Golden Lap', $headline->facts['stamps'][0]['name']);
        $this->assertSame('GoldRush', $headline->facts['oofscore']['leader']['nickname']);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $sent = json_encode($body);

            return $body['model'] === 'claude-sonnet-5-5'
                && $body['output_config']['format']['type'] === 'json_schema'
                && str_contains($body['messages'][0]['content'], 'GoldRush')
                && ! str_contains($sent, 'Realname')
                && ! str_contains($sent, 'Surnamesson');
        });
        Notification::assertSentOnDemand(HeadlineLive::class, fn (HeadlineLive $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'me@example.com');

        $this->get('/races/2027/australian')->assertOk()
            ->assertSee('<h2 class="race-hero__facts-headline" data-race-story>Golden glue in Melbourne</h2>', false)
            ->assertSee('GoldRush took Golden Lap in the race and leads the OOFscore on 20.')
            ->assertDontSee('1 stamp, 1 driver.');
        $this->get('/home')->assertOk()->assertSee('Golden glue in Melbourne');
    }

    public function test_the_mail_is_short_and_links_to_the_race_page_and_the_editor(): void
    {
        Filament::setCurrentPanel('nimda');
        $headline = RaceHeadline::factory()->for($this->melbourne)->create(['generated_headline' => 'Golden glue in Melbourne']);

        $mail = (new HeadlineLive($headline))->toMail(new AnonymousNotifiable);

        $this->assertSame('Headline live: Melbourne outcome', $mail->subject);
        $this->assertSame(url('/races/2027/australian'), $mail->actionUrl);
        $this->assertStringContainsString('race-headlines/'.$headline->id.'/edit', implode(' ', $mail->outroLines));
    }

    public function test_a_made_up_name_fails_the_check_and_the_one_retry_is_published(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $this->fakeClaude([
            ['Speedy McFakeface strikes gold', 'GoldRush took Golden Lap in the race.'],
            ['Golden glue in Melbourne', 'GoldRush took Golden Lap in the race.'],
        ]);

        $headline = app(HeadlineWriter::class)->write($this->melbourne, HeadlineKind::Outcome);

        $this->assertSame(HeadlineStatus::Published, $headline->status);
        $this->assertSame('Golden glue in Melbourne', $headline->headline());
        $this->assertSame(2, $headline->attempts);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => count($request->data()['messages']) === 3
            && str_contains($request->data()['messages'][2]['content'], 'Your text uses a name that is not in the facts: McFakeface.'));
        $this->assertSame([['Try 1: Your text uses a name that is not in the facts: McFakeface.']], [$headline->rejections()]);
    }

    public function test_a_stamp_still_locked_this_season_is_left_out_of_the_facts_and_fails_the_check(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $monaco = $this->weekend(2026, 8, '2026-06-07', 'Monaco Grand Prix', 'Monaco');
        $ledAstray = Achievement::factory()->create(['name' => 'Led Astray']);
        $this->stampFor($ledAstray, $monaco, SessionType::Race, $this->anchor);
        $this->stampFor($this->goldenLap, $monaco, SessionType::Race, $this->goldRush);
        $this->checked($monaco);
        Log::spy();
        $this->fakeClaude([
            ['Led Astray in Monaco', 'Anchor took Led Astray in the race.'],
            ['Led Astray again in Monaco', 'Anchor took Led Astray in the race.'],
            ['Monaco, Led Astray', 'Anchor took Led Astray in the race.'],
        ]);

        $headline = app(HeadlineWriter::class)->write($monaco, HeadlineKind::Outcome);

        $stampProblem = 'Your text names a stamp that is not in the facts: Led Astray.';
        $this->assertSame(['Golden Lap'], array_column($headline->facts['stamps'], 'name'));
        $this->assertSame(HeadlineStatus::Rejected, $headline->status);
        $this->assertSame(3, $headline->attempts);
        Http::assertSentCount(3);
        $this->assertSame(['Led Astray in Monaco', 'Led Astray again in Monaco', 'Monaco, Led Astray'], array_column($headline->tries, 'headline'));
        $this->assertCount(3, $headline->tries);
        foreach ($headline->tries as $try) {
            $this->assertContains($stampProblem, $try['problems']);
        }
        $this->assertContains($stampProblem, $headline->problems);
        Notification::assertNothingSent();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $message === 'Headline not published: it failed the check' && in_array($stampProblem, $context['problems'], true));
        $this->get('/races/2026/monaco')->assertOk()->assertDontSee('data-race-story', false)->assertSee('2 stamps, 2 drivers.');
    }

    public function test_the_check_catches_real_names_unknown_places_numbers_stamps_in_a_preview_and_the_limits(): void
    {
        $this->travelTo('2027-03-24 12:00:00');
        $preview = app(HeadlineFacts::class)->preview($this->shanghai);
        $check = app(HeadlineCheck::class);

        $this->assertSame([], $check->problems('Shanghai, here we glue', 'GoldRush leads on 20 going in, with Anchor on 10.', $preview));
        $this->assertEqualsCanonicalizing([
            'Your text uses a real driver name: Surnamesson. Use nicknames only.',
            'Your text names a place that is not in the facts: Melbourne.',
            'Your text names a stamp that is not in the facts: Golden Lap.',
            'Your text uses a name that is not in the facts: Melbourne.',
            'Your text uses a name that is not in the facts: Golden.',
            'Your text uses a name that is not in the facts: Lap.',
            'Your text uses a number that is not in the facts: 99.',
            'Your text has an exclamation mark; use none.',
            'Your headline has 51 characters; the maximum is 30.',
        ], $check->problems('Surnamesson brings tape and glue to Melbourne again', 'GoldRush wants Golden Lap again, for 99 reasons!', $preview));
        $this->assertSame(['Your intro has 3 sentences; the maximum is 2.'], $check->problems('Shanghai, here we glue', 'GoldRush leads. Anchor follows. Glue sets.', $preview));
    }

    public function test_the_headline_limit_counts_characters_including_spaces_and_accents(): void
    {
        $this->travelTo('2027-03-24 12:00:00');
        $preview = app(HeadlineFacts::class)->preview($this->shanghai);
        $check = app(HeadlineCheck::class);

        $this->assertSame(30, mb_strlen('São-style glue for GoldRush ok'));
        $this->assertSame([], $check->problems('Shanghai glue for GoldRush, ok', 'GoldRush leads on 20 going in.', $preview));
        $this->assertSame(['Your headline has 31 characters; the maximum is 30.'], $check->problems('Shanghai glue for GoldRush, ok?', 'GoldRush leads on 20 going in.', $preview));
    }

    public function test_a_real_surname_only_counts_when_written_with_a_capital(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        Driver::factory()->create(['given_name' => 'Hans', 'family_name' => 'Stuck']);
        $outcome = app(HeadlineFacts::class)->outcome($this->melbourne);
        $check = app(HeadlineCheck::class);

        $this->assertSame([], $check->problems('Golden glue in Melbourne', 'GoldRush stuck the landing for Golden Lap.', $outcome));
        $this->assertContains('Your text uses a real driver name: Stuck. Use nicknames only.', $check->problems('Golden glue in Melbourne', 'GoldRush and Stuck took Golden Lap.', $outcome));
    }

    public function test_no_team_name_ever_and_a_team_without_a_pun_name_is_told_through_its_drivers(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $redBull = $this->team(2027, 'red_bull');
        $redBull->team->update(['name' => 'Red Bull']);
        $redBull->update(['name' => 'Red Bull']);
        $this->team(2027, 'paperworks')->update(['name' => 'Paperworks F1 Team']);
        $this->teamStamp(Achievement::factory()->create(['name' => 'Pit Party']), $this->melbourne, $redBull, [$this->goldRush, $this->anchor]);

        $outcome = app(HeadlineFacts::class)->outcome($this->melbourne);
        $pitParty = collect($outcome->facts['stamps'])->firstWhere('name', 'Pit Party');
        $check = app(HeadlineCheck::class);

        $this->assertSame([['team_stamp_for_drivers' => ['GoldRush', 'Anchor'], 'times' => 1]], $pitParty['earners']);
        $this->assertStringNotContainsString('Red Bull', json_encode($outcome->facts));
        $this->assertSame([], $check->problems('Pit Party in Melbourne', 'GoldRush and Anchor threw a Pit Party.', $outcome));
        $this->assertContains("Your text names a team: Red Bull. Never name a team; tell a team stamp through its drivers' nicknames.", $check->problems('Red Bull party in Melbourne', 'GoldRush and Anchor threw a Pit Party.', $outcome));
        $this->assertContains("Your text names a team: Paperworks. Never name a team; tell a team stamp through its drivers' nicknames.", $check->problems('Pit Party in Melbourne', 'GoldRush beat Paperworks to Pit Party.', $outcome));
        $this->assertContains("Your text names a team: Racing Bulls. Never name a team; tell a team stamp through its drivers' nicknames.", $check->problems('Pit Party in Melbourne', 'GoldRush beat the Racing Bulls to Pit Party.', $outcome));
        $this->assertSame([], $check->problems('Pit Party in Melbourne', 'GoldRush and Anchor were racing bulls at the Pit Party.', $outcome));
    }

    public function test_a_team_stamp_is_told_by_the_teams_pun_name(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $redBull = $this->team(2027, 'red_bull');
        $redBull->update(['name' => 'Red Bull', 'pun_name' => 'Bull Run']);
        $this->teamStamp(Achievement::factory()->create(['name' => 'Pit Party']), $this->melbourne, $redBull, [$this->goldRush]);

        $outcome = app(HeadlineFacts::class)->outcome($this->melbourne);

        $this->assertSame([['team_pun_name' => 'Bull Run', 'times' => 1]], collect($outcome->facts['stamps'])->firstWhere('name', 'Pit Party')['earners']);
        $this->assertSame([], app(HeadlineCheck::class)->problems('Bull Run throw a party', 'Bull Run earned Pit Party in Melbourne.', $outcome));
    }

    public function test_a_team_name_that_is_also_a_word_in_the_facts_is_not_flagged(): void
    {
        $this->travelTo('2027-03-10 12:00:00');
        $this->team(2027, 'march')->update(['name' => 'March']);
        $preview = app(HeadlineFacts::class)->preview($this->melbourne);

        $this->assertStringContainsString('March', $preview->facts['round']['dates']);
        $this->assertSame([], app(HeadlineCheck::class)->problems('Melbourne, here we glue', 'The season starts on 14 March in Melbourne.', $preview));
    }

    public function test_stamp_names_only_count_when_capitalised_and_possessives_are_understood(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        Achievement::factory()->create(['name' => 'Took the Lead']);
        $foolsGold = Achievement::factory()->create(['name' => "Fool's Gold"]);
        $this->stampFor($foolsGold, $this->melbourne, SessionType::Race, $this->anchor);
        $outcome = app(HeadlineFacts::class)->outcome($this->melbourne);
        $check = app(HeadlineCheck::class);

        $this->assertSame([], $check->problems('Golden glue in Melbourne', 'GoldRush took the lead and Golden Lap.', $outcome));
        $this->assertContains('Your text names a stamp that is not in the facts: Took the Lead.', $check->problems('Golden glue in Melbourne', 'GoldRush Took the Lead.', $outcome));
        $this->assertSame([], $check->problems("Fool's Gold for Anchor", "Anchor found Fool's Gold in the race.", $outcome));
        $this->assertSame([], $check->problems('Fool’s Gold for Anchor', 'Anchor found Fool’s Gold in the race.', $outcome));
    }

    public function test_the_season_s_earlier_headlines_go_along_so_they_are_not_repeated(): void
    {
        $this->travelTo('2027-03-30 12:00:00');
        RaceHeadline::factory()->for($this->melbourne)->create(['generated_headline' => 'Golden glue in Melbourne', 'generated_intro' => 'GoldRush took Golden Lap.']);
        $this->stampFor($this->goldenLap, $this->shanghai, SessionType::Race, $this->anchor);
        $this->checked($this->shanghai);
        $this->fakeClaude([['Anchor strikes gold', 'Anchor took Golden Lap in Shanghai.']]);

        app(HeadlineWriter::class)->write($this->shanghai, HeadlineKind::Outcome);

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->data()['messages'][0]['content'], "Already published this season (do not reuse their jokes, phrasings or verbs):\n- Round 1 outcome: Golden glue in Melbourne. GoldRush took Golden Lap.\n\nThe facts of the race weekend:"));
    }

    public function test_the_facts_say_who_led_after_last_round_and_whether_the_lead_changed_hands_without_counts(): void
    {
        $this->travelTo('2027-03-30 12:00:00');
        $this->stampFor($this->goldenLap, $this->shanghai, SessionType::Race, $this->anchor);
        $this->checked($this->shanghai);
        $this->oofscores($this->shanghai, [$this->anchor->id => 35, $this->goldRush->id => 20]);
        $facts = app(HeadlineFacts::class);

        $first = $facts->outcome($this->melbourne)->facts;
        $second = $facts->outcome($this->shanghai)->facts;

        $this->assertNull($first['oofscore']['leader_after_last_round']);
        $this->assertNull($first['oofscore']['lead_changed_hands_this_weekend']);
        $this->assertSame('GoldRush', $second['oofscore']['leader_after_last_round']['nickname']);
        $this->assertSame('Anchor', $second['oofscore']['leader']['nickname']);
        $this->assertTrue($second['oofscore']['lead_changed_hands_this_weekend']);
        $this->assertArrayNotHasKey('stamps_this_weekend', $second);
        $this->assertArrayNotHasKey('drivers_with_stamps', $second);

        $preview = $facts->preview($this->weekend(2027, 3, '2027-04-11', 'Japanese Grand Prix', 'Suzuka'))->facts['standings_going_in'];
        $this->assertSame(['Anchor', 'GoldRush', true], [$preview['leader']['nickname'], $preview['leader_the_round_before']['nickname'], $preview['lead_changed_hands_last_round']]);
    }

    public function test_the_prompt_holds_the_house_rules(): void
    {
        foreach (['one story per race', 'Never name a real team', 'team_pun_name', 'Always "he"', 'At most one number in the intro', 'Never give a count of stamps or drivers', 'lead_changed_hands_this_weekend', 'at most 30 characters', 'No sweeping claims', 'only when it changed hands', 'only when that is the actual story', 'Do not reuse their jokes, phrasings or verbs', 'Never write "stamp of the weekend" in the intro', 'No tier words', 'Start the intro differently from every earlier intro'] as $rule) {
            $this->assertStringContainsString($rule, HeadlineWriter::SYSTEM_PROMPT);
        }
    }

    public function test_a_sensitive_weekend_is_skipped_without_asking_claude_and_the_facts_show(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        MomentSensitivity::factory()->create(['round_id' => $this->melbourne->id]);

        $headline = app(HeadlineWriter::class)->write($this->melbourne, HeadlineKind::Outcome);

        $this->assertSame(HeadlineStatus::Skipped, $headline->status);
        Http::assertNothingSent();
        Notification::assertNothingSent();
        $this->get('/races/2027/australian')->assertOk()->assertDontSee('data-race-story', false);
    }

    public function test_a_published_headline_hides_when_the_weekend_is_flagged_sensitive_afterwards(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        RaceHeadline::factory()->for($this->melbourne)->create(['generated_headline' => 'Golden glue in Melbourne']);
        $this->get('/races/2027/australian')->assertSee('Golden glue in Melbourne');

        MomentSensitivity::factory()->create(['round_id' => $this->melbourne->id]);

        $this->get('/races/2027/australian')->assertDontSee('Golden glue in Melbourne')->assertSee('1 stamp, 1 driver.');
    }

    public function test_a_hand_edit_wins_and_survives_both_automatic_and_manual_regeneration(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $headline = RaceHeadline::factory()->for($this->melbourne)->create([
            'generated_headline' => 'Golden glue in Melbourne',
            'edited_headline' => 'My own Melbourne headline',
            'edited_intro' => 'Written by hand.',
            'edited_at' => now(),
            'fingerprint' => HeadlineFacts::fingerprint($this->melbourne),
        ]);
        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne, SessionType::Race, $this->anchor);

        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));

        $this->fakeClaude([['Two stamps in Melbourne', 'GoldRush took Golden Lap and Anchor took Kerb Hopper.']]);
        app(HeadlineWriter::class)->write($this->melbourne, HeadlineKind::Outcome, byHand: true);

        $headline->refresh();
        $this->assertSame('Two stamps in Melbourne', $headline->generated_headline);
        $this->assertSame('My own Melbourne headline', $headline->headline());
        $this->assertSame('My own Melbourne headline', $headline->captionLine());
        Notification::assertNothingSent();
        $this->get('/races/2027/australian')->assertSee('My own Melbourne headline')->assertSee('Written by hand.');
    }

    public function test_changed_awards_regenerate_an_unedited_outcome(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        RaceHeadline::factory()->for($this->melbourne)->create(['fingerprint' => HeadlineFacts::fingerprint($this->melbourne)]);
        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));

        $this->stampFor(Achievement::factory()->create(['name' => 'Kerb Hopper']), $this->melbourne, SessionType::Race, $this->anchor);

        $due = app(DueHeadlines::class)->at(CarbonImmutable::now());
        $this->assertSame([[$this->melbourne->id, HeadlineKind::Outcome, 'awards changed']], $due->map(fn (array $row): array => [$row['round']->id, $row['kind'], $row['reason']])->all());

        $this->fakeClaude([['Two stamps in Melbourne', 'GoldRush took Golden Lap and Anchor took Kerb Hopper.']]);
        $this->artisan('oof:headlines')->assertSuccessful();
        $this->assertSame('Two stamps in Melbourne', RaceHeadline::query()->sole()->headline());
    }

    public function test_a_change_the_facts_do_not_show_only_updates_the_fingerprint(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $headline = RaceHeadline::factory()->for($this->melbourne)->create([
            'facts' => app(HeadlineFacts::class)->outcome($this->melbourne)->facts,
            'fingerprint' => 'before the rule change',
        ]);

        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));
        $this->assertSame(HeadlineFacts::fingerprint($this->melbourne), $headline->refresh()->fingerprint);
        $this->assertSame('Tape holds, glue sets', $headline->headline());
    }

    public function test_the_outcome_waits_until_the_race_is_checked_and_no_award_is_pending(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $this->sessionOf($this->melbourne, SessionType::Race)->update(['achievements_checked_at' => null]);
        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));

        $this->checked($this->melbourne);
        $this->stampFor(Achievement::factory()->create(), $this->melbourne, attributes: ['status' => AwardStatus::Pending]);
        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));
    }

    public function test_the_preview_is_due_from_the_wednesday_once_with_the_standings_going_in_and_no_stamps(): void
    {
        RaceHeadline::factory()->for($this->melbourne)->create(['fingerprint' => HeadlineFacts::fingerprint($this->melbourne)]);

        $this->travelTo('2027-03-23 06:00:00');
        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));

        $this->travelTo('2027-03-24 14:00:00');
        $due = app(DueHeadlines::class)->at(CarbonImmutable::now());
        $this->assertSame([[$this->shanghai->id, HeadlineKind::Preview]], $due->map(fn (array $row): array => [$row['round']->id, $row['kind']])->all());

        $this->fakeClaude([['Shanghai, here we glue', 'GoldRush leads on 20 going in, with Anchor on 10.']]);
        $this->artisan('oof:headlines')->assertSuccessful();

        $preview = RaceHeadline::query()->where('kind', HeadlineKind::Preview)->sole();
        $this->assertSame(HeadlineStatus::Published, $preview->status);
        $this->assertSame(1, $preview->facts['standings_going_in']['after_round']);
        $this->assertSame('GoldRush', $preview->facts['standings_going_in']['leader']['nickname']);
        $this->assertEquals(['unlocked' => 1, 'of' => 1], $preview->facts['stamps_unlocked_this_season']);
        $this->assertStringNotContainsString('Golden Lap', json_encode($preview->facts));
        $this->assertCount(0, app(DueHeadlines::class)->at(CarbonImmutable::now()));

        $this->get('/races/2027/chinese')->assertSee('<h2 class="race-hero__facts-headline" data-race-story>Shanghai, here we glue</h2>', false);
        $this->get('/home')->assertSee('Shanghai, here we glue')->assertDontSee('Golden glue');
    }

    public function test_without_a_published_headline_the_facts_show(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $this->get('/races/2027/australian')->assertDontSee('data-race-story', false)->assertSee('1 stamp, 1 driver.');

        foreach ([HeadlineStatus::Rejected, HeadlineStatus::Removed, HeadlineStatus::Skipped] as $status) {
            RaceHeadline::query()->updateOrCreate(['round_id' => $this->melbourne->id, 'kind' => HeadlineKind::Outcome], [
                'status' => $status, 'generated_headline' => 'Not to be shown', 'generated_intro' => 'Hidden.',
            ]);

            $this->get('/races/2027/australian')->assertDontSee('Not to be shown')->assertSee('1 stamp, 1 driver.');
        }
    }

    public function test_a_headline_naming_a_stamp_locked_this_season_is_hidden(): void
    {
        $this->headlineNamingLedAstray(unlockedThisSeason: false);

        $this->get('/races/2026/monaco')->assertDontSee('Led Astray round Monaco')->assertDontSee('data-race-story', false);
    }

    public function test_a_headline_naming_a_stamp_shows_once_it_is_unlocked_this_season(): void
    {
        $this->headlineNamingLedAstray(unlockedThisSeason: true);

        $this->get('/races/2026/monaco')->assertSee('Led Astray round Monaco');
    }

    public function test_the_admin_edits_regenerates_and_removes_a_headline_next_to_its_facts(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));
        Filament::setCurrentPanel('nimda');
        $headline = RaceHeadline::factory()->for($this->melbourne)->create([
            'status' => HeadlineStatus::Rejected,
            'generated_headline' => 'Speedy McFakeface strikes gold',
            'problems' => ['Your text uses a name that is not in the facts: McFakeface.'],
            'tries' => [
                ['headline' => 'Speedy McFakeface strikes gold', 'intro' => 'GoldRush took Golden Lap.', 'problems' => ['Your text uses a name that is not in the facts: McFakeface.']],
                ['headline' => 'Speedy McFakeface, gold again', 'intro' => 'GoldRush took Golden Lap.', 'problems' => ['Your headline has 31 characters; the maximum is 30.']],
            ],
            'facts' => app(HeadlineFacts::class)->outcome($this->melbourne)->facts,
        ]);

        Livewire::test(ListRaceHeadlines::class)
            ->assertSee('Try 1: Your text uses a name that is not in the facts: McFakeface.')
            ->assertSee('Try 2: Your headline has 31 characters; the maximum is 30.');

        Livewire::test(EditRaceHeadline::class, ['record' => $headline->getRouteKey()])
            ->assertSee('Facts given to Claude')
            ->assertSee('Golden Lap')
            ->assertSee('Try 2:')
            ->assertSee('Speedy McFakeface, gold again')
            ->assertSee('Your headline has 31 characters; the maximum is 30.')
            ->fillForm(['edited_headline' => 'Gold for GoldRush', 'edited_intro' => 'GoldRush took Golden Lap.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $headline->refresh();
        $this->assertSame(HeadlineStatus::Published, $headline->status);
        $this->assertNotNull($headline->edited_at);
        $this->get('/races/2027/australian')->assertSee('Gold for GoldRush');

        $this->fakeClaude([['Golden glue in Melbourne', 'GoldRush took Golden Lap in the race.']]);
        Livewire::test(EditRaceHeadline::class, ['record' => $headline->getRouteKey()])
            ->callAction('regenerate')
            ->assertNotified('Headline live');
        $this->assertSame('Gold for GoldRush', $headline->refresh()->headline());
        $this->assertSame('Golden glue in Melbourne', $headline->generated_headline);

        Livewire::test(EditRaceHeadline::class, ['record' => $headline->getRouteKey()])->callAction('remove');
        $this->assertSame(HeadlineStatus::Removed, $headline->refresh()->status);
        $this->get('/races/2027/australian')->assertDontSee('Gold for GoldRush')->assertSee('1 stamp, 1 driver.');

        $this->artisan('oof:headlines')->assertSuccessful();
        $this->assertSame(HeadlineStatus::Removed, $headline->refresh()->status);
    }

    public function test_the_backfill_dry_run_counts_archive_races_without_asking_claude(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $monaco = $this->weekend(2026, 8, '2026-06-07', 'Monaco Grand Prix', 'Monaco');
        $this->stampFor($this->goldenLap, $monaco, SessionType::Race, $this->goldRush);
        $this->checked($monaco);
        $this->checked($this->weekend(2026, 9, '2026-06-21', 'Spanish Grand Prix', 'Spain'));

        $this->artisan('oof:headlines:backfill', ['--dry-run' => true])
            ->expectsOutputToContain('2 races without an outcome headline in 2026: 2 to write, 0 sensitive')
            ->expectsOutputToContain('Estimated cost')
            ->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame(0, RaceHeadline::query()->count());
    }

    public function test_the_backfill_rewrite_replaces_generated_outcomes_and_keeps_hand_edits(): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $monaco = $this->weekend(2026, 8, '2026-06-07', 'Monaco Grand Prix', 'Monaco');
        $this->stampFor($this->goldenLap, $monaco, SessionType::Race, $this->goldRush);
        $this->checked($monaco);
        $spain = $this->weekend(2026, 9, '2026-06-21', 'Spanish Grand Prix', 'Spain');
        $this->stampFor($this->goldenLap, $spain, SessionType::Race, $this->goldRush);
        $this->checked($spain);
        RaceHeadline::factory()->for($monaco)->create(['generated_headline' => 'Old Monaco headline']);
        RaceHeadline::factory()->for($spain)->create(['generated_headline' => 'Old Spain headline', 'edited_headline' => 'My Spain headline', 'edited_at' => now()]);
        $this->fakeClaude([['Golden Lap in Monaco', 'GoldRush took Golden Lap.']]);

        $this->artisan('oof:headlines:backfill', ['--year' => [2026], '--rewrite' => true])
            ->expectsOutputToContain('1 races to write (again) in 2026')
            ->assertSuccessful();

        Http::assertSentCount(1);
        $this->assertSame('Golden Lap in Monaco', RaceHeadline::query()->where('round_id', $monaco->id)->sole()->headline());
        $this->assertSame('Old Spain headline', RaceHeadline::query()->where('round_id', $spain->id)->sole()->generated_headline);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $answers  Headline and intro, one per call
     */
    private function fakeClaude(array $answers): void
    {
        $sequence = Http::sequence();

        foreach ($answers as [$headline, $intro]) {
            $sequence->push([
                'id' => 'msg_test',
                'type' => 'message',
                'role' => 'assistant',
                'model' => 'claude-sonnet-5-5',
                'content' => [
                    ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
                    ['type' => 'text', 'text' => json_encode(['headline' => $headline, 'intro' => $intro])],
                ],
                'stop_reason' => 'end_turn',
                'usage' => ['input_tokens' => 2000, 'output_tokens' => 400],
            ]);
        }

        Http::fake(['api.anthropic.com/*' => $sequence]);
    }

    private function headlineNamingLedAstray(bool $unlockedThisSeason): void
    {
        $this->travelTo('2027-03-16 12:00:00');
        $monaco = $this->weekend(2026, 8, '2026-06-07', 'Monaco Grand Prix', 'Monaco');
        $ledAstray = Achievement::factory()->create(['name' => 'Led Astray']);
        $this->stampFor($ledAstray, $monaco, SessionType::Race, $this->anchor);
        RaceHeadline::factory()->for($monaco)->create(['edited_headline' => 'Led Astray round Monaco', 'edited_intro' => 'Anchor took Led Astray.']);

        if ($unlockedThisSeason) {
            $this->stampFor($ledAstray, $this->melbourne, SessionType::Race, $this->anchor);
        }
    }

    private function checked(Round $round): void
    {
        $this->sessionOf($round, SessionType::Race)->update(['achievements_checked_at' => now()]);
    }
}
