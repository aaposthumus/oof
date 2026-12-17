<?php

namespace Tests\Feature\Headlines;

use App\Enums\AchievementShelf;
use App\Enums\AchievementTier;
use App\Enums\AwardStatus;
use App\Enums\HeadlineKind;
use App\Enums\HeadlineStatus;
use App\Enums\SessionType;
use App\Filament\Resources\RaceHeadlines\Pages\EditRaceHeadline;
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
            && str_contains($request->data()['messages'][2]['content'], 'It uses a name that is not in the facts: McFakeface.'));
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
        ]);

        $headline = app(HeadlineWriter::class)->write($monaco, HeadlineKind::Outcome);

        $this->assertSame(['Golden Lap'], array_column($headline->facts['stamps'], 'name'));
        $this->assertSame(HeadlineStatus::Rejected, $headline->status);
        $this->assertContains('It names a stamp that is not in the facts: Led Astray.', $headline->problems);
        Notification::assertNothingSent();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => $message === 'Headline not published: it failed the check' && in_array('It names a stamp that is not in the facts: Led Astray.', $context['problems'], true));
        $this->get('/races/2026/monaco')->assertOk()->assertDontSee('data-race-story', false)->assertSee('2 stamps, 2 drivers.');
    }

    public function test_the_check_catches_real_names_unknown_places_numbers_stamps_in_a_preview_and_the_limits(): void
    {
        $this->travelTo('2027-03-24 12:00:00');
        $preview = app(HeadlineFacts::class)->preview($this->shanghai);
        $check = app(HeadlineCheck::class);

        $this->assertSame([], $check->problems('Shanghai, here we glue', 'GoldRush leads on 20 going in, with Anchor on 10.', $preview));
        $this->assertEqualsCanonicalizing([
            'It uses a real driver name: Surnamesson.',
            'It uses a name that is not in the facts: Melbourne.',
            'It names a place that is not in the facts: Melbourne.',
            'It names a stamp that is not in the facts: Golden Lap.',
            'It uses a name that is not in the facts: Golden.',
            'It uses a name that is not in the facts: Lap.',
            'It uses a number that is not in the facts: 99.',
            'It uses an exclamation mark.',
            'The headline has 8 words, at most 6 allowed.',
        ], $check->problems('Surnamesson brings tape and glue to Melbourne again', 'GoldRush wants Golden Lap again, for 99 reasons!', $preview));
        $this->assertSame(['The intro has 3 sentences, at most 2 allowed.'], $check->problems('Shanghai, here we glue', 'GoldRush leads. Anchor follows. Glue sets.', $preview));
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
            'problems' => ['It uses a name that is not in the facts: McFakeface.'],
            'facts' => app(HeadlineFacts::class)->outcome($this->melbourne)->facts,
        ]);

        Livewire::test(EditRaceHeadline::class, ['record' => $headline->getRouteKey()])
            ->assertSee('Facts given to Claude')
            ->assertSee('Golden Lap')
            ->assertSee('It uses a name that is not in the facts: McFakeface.')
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
