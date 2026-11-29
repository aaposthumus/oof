<?php

namespace App\Support\PreRace;

use App\Enums\TyreSuggestionStatus;
use App\Models\PirelliPressRelease;
use App\Models\Round;
use App\Models\TyreNominationSuggestion;
use App\Support\PacedHttpClient;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

/**
 * Reads Pirelli's news feed (one request: it carries the full text of the
 * latest releases) and stores the tyre nominations its F1 releases announce
 * as suggestions. A release is read again only when Pirelli changed it.
 * Suggestions never become nominations by themselves.
 */
class PirelliSuggestionReader
{
    private const PressPageNamespace = 'http://www.presspage.com/rss/';

    private PacedHttpClient $http;

    public function __construct(private PirelliReleaseParser $parser)
    {
        $this->http = new PacedHttpClient(config('pirelli'));
    }

    /**
     * @return array{read: int, unchanged: int, suggestions: list<string>, skipped: list<string>}
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function run(): array
    {
        $report = ['read' => 0, 'unchanged' => 0, 'suggestions' => [], 'skipped' => []];

        foreach ($this->formulaOneReleases($this->http->get(config('pirelli.feed_path'))->body()) as $item) {
            $release = PirelliPressRelease::firstWhere('url', $item['url']);

            if ($release !== null && $release->modified_at?->equalTo($item['modified_at'] ?? $item['published_at'])) {
                $report['unchanged']++;

                continue;
            }

            $rounds = $this->roundsAfter($item['published_at']);
            $result = $this->parser->parse($item['title'], $item['text'], $this->names($rounds), $item['race_tags']);

            DB::transaction(function () use ($item, $release, $rounds, $result, &$report) {
                $release = $this->remember($item, $release, count($result['nominations']));

                foreach ($result['nominations'] as $roundId => $compounds) {
                    $suggestion = $this->suggest($rounds[$roundId], $compounds, $release);
                    $report['suggestions'][] = "{$rounds[$roundId]->season->year} R{$rounds[$roundId]->round_number} {$rounds[$roundId]->name}: {$suggestion->compounds()} ({$suggestion->status->label()})";
                }
            });

            $report['read']++;
            array_push($report['skipped'], ...array_map(fn (string $reason) => "{$item['title']}: {$reason}", $result['skipped']));
        }

        return $report;
    }

    /**
     * The feed's Formula 1 releases, with their text as plain text.
     *
     * @return list<array{url: string, title: string, text: string, race_tags: list<string>, published_at: CarbonImmutable, modified_at: ?CarbonImmutable}>
     */
    public function formulaOneReleases(string $feed): array
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($feed, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false || ! isset($xml->channel)) {
            throw new RuntimeException('Pirelli\'s news feed is not valid XML.');
        }

        $releases = [];

        foreach ($xml->channel->item as $item) {
            $categories = array_map('trim', explode(',', implode(',', array_map('strval', iterator_to_array($item->category, false)))));

            if (! in_array('Formula 1', $categories, true)) {
                continue;
            }

            $modified = (string) $item->children(self::PressPageNamespace)->lastModified;

            $releases[] = [
                'url' => trim((string) $item->link),
                'title' => trim(html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5)),
                'text' => $this->plainText((string) $item->description),
                'race_tags' => array_values(array_filter($categories, fn (string $category) => preg_match('/^\d{4} .+ Grand Prix$/', $category) === 1)),
                'published_at' => CarbonImmutable::parse((string) $item->pubDate)->utc(),
                'modified_at' => $modified === '' ? null : CarbonImmutable::parse($modified)->utc(),
            ];
        }

        return $releases;
    }

    private function plainText(string $html): string
    {
        $text = preg_replace('#<(?:br|/p|/div|/li|/h\d)\b[^>]*>#i', ' ', $html);

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5)));
    }

    /**
     * The rounds held from the day a release was published to the horizon.
     *
     * @return array<int, Round>
     */
    private function roundsAfter(CarbonImmutable $publishedAt): array
    {
        return Round::query()
            ->with(['season', 'circuit', 'tyreNomination'])
            ->whereDate('date', '>=', $publishedAt->toDateString())
            ->whereDate('date', '<=', $publishedAt->addDays(config('pirelli.horizon_days'))->toDateString())
            ->get()
            ->keyBy('id')
            ->all();
    }

    /**
     * @param  array<int, Round>  $rounds
     * @return array<int, array{places: list<string>, race_names: list<string>}>
     */
    private function names(array $rounds): array
    {
        $byGrandPrix = fn (?string $name) => $name === null || ! str_contains($name, ' Grand Prix') ? null : trim(Str::before($name, ' Grand Prix'));

        return array_map(fn (Round $round) => [
            'places' => array_values(array_filter([
                $round->circuit?->locality,
                $round->short_name,
                ...config('pirelli.place_names')[$round->circuit?->jolpica_circuit_id] ?? [],
            ])),
            'race_names' => array_values(array_filter([
                $byGrandPrix($round->name),
                $byGrandPrix($round->jolpica_race_name),
                ...config('pirelli.race_names')[$round->circuit?->jolpica_circuit_id] ?? [],
            ])),
        ], $rounds);
    }

    /**
     * @param  array{url: string, title: string, published_at: CarbonImmutable, modified_at: ?CarbonImmutable}  $item
     */
    private function remember(array $item, ?PirelliPressRelease $release, int $suggestionsFound): PirelliPressRelease
    {
        $release ??= new PirelliPressRelease(['url' => $item['url']]);
        $release->fill([
            'title' => Str::limit($item['title'], 250),
            'published_at' => $item['published_at'],
            'modified_at' => $item['modified_at'] ?? $item['published_at'],
            'checked_at' => now(),
            'suggestions_found' => $suggestionsFound,
        ])->save();

        return $release;
    }

    /**
     * Store the suggestion: pending, or settled at once when the round already
     * has a nomination. A suggestion already decided on is left as it is.
     *
     * @param  array{hard: int, medium: int, soft: int}  $compounds
     */
    private function suggest(Round $round, array $compounds, PirelliPressRelease $release): TyreNominationSuggestion
    {
        $suggestion = TyreNominationSuggestion::firstOrNew(['round_id' => $round->id, 'pirelli_press_release_id' => $release->id]);

        if ($suggestion->exists && ! $suggestion->status->isOpen()) {
            return $suggestion;
        }

        $nomination = $round->tyreNomination;
        $status = match (true) {
            $nomination === null => TyreSuggestionStatus::Pending,
            [$nomination->hard, $nomination->medium, $nomination->soft] === array_values($compounds) => TyreSuggestionStatus::Matched,
            default => TyreSuggestionStatus::Differs,
        };

        $suggestion->fill([...$compounds, 'status' => $status])->save();

        return $suggestion;
    }
}
