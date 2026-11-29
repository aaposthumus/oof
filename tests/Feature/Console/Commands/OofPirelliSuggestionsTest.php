<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\TyreSuggestionStatus;
use App\Models\Circuit;
use App\Models\PirelliPressRelease;
use App\Models\Round;
use App\Models\Season;
use App\Models\TyreNomination;
use App\Models\TyreNominationSuggestion;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The feed items are written for these tests in the shape of Pirelli's news
 * feed; no release text is copied.
 */
class OofPirelliSuggestionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const FINAL_RACES = 'https://press.pirelli.com/tyre-compounds-for-the-final-races/';

    private Round $vegas;

    private Round $qatar;

    private string $feed = '';

    protected function setUp(): void
    {
        parent::setUp();

        config(['pirelli.min_request_interval_ms' => 0]);
        Http::preventStrayRequests();
        Http::fake(['press.pirelli.com/*' => fn () => Http::response($this->feed, 200, ['Content-Type' => 'application/xml'])]);
        $this->travelTo('2026-11-14 08:40:00');

        $season = Season::firstOrCreate(['year' => 2026]);
        $this->vegas = Round::factory()->for($season)->for(Circuit::factory()->state(['jolpica_circuit_id' => 'vegas', 'locality' => 'Las Vegas']))->create(['round_number' => 21, 'name' => 'Las Vegas Grand Prix', 'short_name' => 'Las Vegas', 'jolpica_race_name' => 'Las Vegas Grand Prix', 'date' => '2026-11-22']);
        $this->qatar = Round::factory()->for($season)->for(Circuit::factory()->state(['jolpica_circuit_id' => 'losail', 'locality' => 'Lusail']))->create(['round_number' => 22, 'name' => 'Qatar Grand Prix', 'short_name' => 'Qatar', 'jolpica_race_name' => 'Qatar Grand Prix', 'date' => '2026-11-29']);
    }

    /**
     * @param  list<array{link: string, title: string, text: string, categories: string, published?: string, modified?: string}>  $items
     */
    private function fakeFeed(array $items): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><rss xmlns:pp="http://www.presspage.com/rss/" version="2.0"><channel><title>Newsroom</title>';

        foreach ($items as $item) {
            $xml .= '<item><title>'.htmlspecialchars($item['title']).'</title><link>'.$item['link'].'</link>'
                .'<description><![CDATA[<p>'.$item['text'].'</p>]]></description><category>'.$item['categories'].'</category>'
                .'<pubDate>'.($item['published'] ?? 'Fri, 13 Nov 2026 17:13:08 +0100').'</pubDate><pp:lastModified>'.($item['modified'] ?? 'Fri, 13 Nov 2026 16:13:09 +0000').'</pp:lastModified></item>';
        }

        $this->feed = $xml.'</channel></rss>';
    }

    /**
     * @return array{link: string, title: string, text: string, categories: string, published?: string, modified?: string}
     */
    private function finalRaces(array $attributes = []): array
    {
        return [
            'link' => self::FINAL_RACES,
            'title' => 'Tyre compounds for the final races',
            'text' => 'The softest trio (C3, C4 and C5) will be available in Las Vegas, while the hardest selection (C1, C2 and C3) will be allocated for Qatar.',
            'categories' => '2026 Season,2026 Tyre compound choices,news,Formula 1',
            ...$attributes,
        ];
    }

    public function test_stores_each_races_nomination_as_a_pending_suggestion_with_its_release(): void
    {
        $this->fakeFeed([$this->finalRaces()]);

        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();

        $suggestions = TyreNominationSuggestion::with('release')->orderBy('round_id')->get();
        $this->assertSame([[$this->vegas->id, 3, 4, 5], [$this->qatar->id, 1, 2, 3]], $suggestions->map(fn ($suggestion) => [$suggestion->round_id, $suggestion->hard, $suggestion->medium, $suggestion->soft])->all());
        $this->assertSame([TyreSuggestionStatus::Pending], $suggestions->pluck('status')->unique()->values()->all());
        $this->assertSame(self::FINAL_RACES, $suggestions->first()->release->url);
        $this->assertSame('2026-11-13 16:13:08', $suggestions->first()->release->published_at->toDateTimeString());
        $this->assertSame(0, TyreNomination::count());
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://press.pirelli.com/tagfeed/en/tags/news' && $request->header('User-Agent') === ['OOFONE/1.0 theoofone.com']);
    }

    public function test_never_touches_a_nomination_and_says_whether_it_matches(): void
    {
        TyreNomination::factory()->for($this->vegas)->manual()->create(['hard' => 3, 'medium' => 4, 'soft' => 5]);
        TyreNomination::factory()->for($this->qatar)->create(['hard' => 2, 'medium' => 3, 'soft' => 4]);
        $this->fakeFeed([$this->finalRaces()]);

        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();

        $this->assertSame(TyreSuggestionStatus::Matched, TyreNominationSuggestion::firstWhere('round_id', $this->vegas->id)->status);
        $this->assertSame(TyreSuggestionStatus::Differs, TyreNominationSuggestion::firstWhere('round_id', $this->qatar->id)->status);
        $this->assertSame([2, 3, 4], [$this->qatar->tyreNomination->hard, $this->qatar->tyreNomination->medium, $this->qatar->tyreNomination->soft]);
    }

    public function test_leaves_out_releases_about_other_series(): void
    {
        $this->fakeFeed([$this->finalRaces(['categories' => 'Moto,Motorsport,news', 'link' => 'https://press.pirelli.com/moto/'])]);

        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();

        $this->assertSame(0, PirelliPressRelease::count());
        $this->assertSame(0, TyreNominationSuggestion::count());
    }

    public function test_reads_a_release_again_only_when_pirelli_changed_it(): void
    {
        $this->fakeFeed([$this->finalRaces()]);
        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();
        TyreNominationSuggestion::firstWhere('round_id', $this->vegas->id)->update(['status' => TyreSuggestionStatus::Dismissed]);

        $this->artisan('oof:pirelli-suggestions')->expectsOutputToContain('1 unchanged')->assertSuccessful();

        $this->fakeFeed([$this->finalRaces(['modified' => 'Sat, 14 Nov 2026 07:00:00 +0000', 'text' => 'The softest trio (C3, C4 and C5) will be available in Las Vegas, while the hardest selection (C2, C3 and C4) will be allocated for Qatar.'])]);
        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();

        $this->assertSame(TyreSuggestionStatus::Dismissed, TyreNominationSuggestion::firstWhere('round_id', $this->vegas->id)->status);
        $this->assertSame(2, TyreNominationSuggestion::firstWhere('round_id', $this->qatar->id)->hard);
        $this->assertSame(2, TyreNominationSuggestion::count());
    }

    public function test_a_release_is_only_matched_to_the_races_of_the_months_after_it(): void
    {
        $this->fakeFeed([$this->finalRaces(['published' => 'Mon, 15 Jun 2026 10:00:00 +0200', 'modified' => 'Mon, 15 Jun 2026 08:00:00 +0000'])]);

        $this->artisan('oof:pirelli-suggestions')->assertSuccessful();

        $this->assertSame(0, TyreNominationSuggestion::count());
        $this->assertSame(1, PirelliPressRelease::count());
    }

    public function test_an_unreadable_feed_fails_without_storing_anything(): void
    {
        $this->feed = '<html>Request Rejected</html';

        $this->artisan('oof:pirelli-suggestions')->assertFailed();

        $this->assertSame(0, PirelliPressRelease::count());
    }
}
