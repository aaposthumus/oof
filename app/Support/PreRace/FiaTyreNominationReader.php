<?php

namespace App\Support\PreRace;

use App\Enums\TyreNominationSource;
use App\Models\Round;
use App\Support\PacedHttpClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use RuntimeException;

/**
 * Finds a round's Pirelli preview among the FIA's event documents, reads its
 * compound table and stores the nomination (source fia), unless the round
 * already has one entered by hand. The latest version of the preview wins.
 */
class FiaTyreNominationReader
{
    private PacedHttpClient $http;

    /** @var array<int, string> FIA season path segments ("season-2026-2072") by year */
    private array $seasons = [];

    public function __construct(
        private PirelliPreviewParser $parser,
        private PdfTextExtractor $pdfText,
        private TyreNominationRecorder $recorder,
    ) {
        $this->http = new PacedHttpClient(config('fia'));
    }

    /**
     * @return array{status: 'stored'|'kept'|'not_found'|'unreadable', url: ?string, compounds: array{hard: int, medium: int, soft: int}|null}
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function read(Round $round): array
    {
        $round->loadMissing('season');
        $previews = $this->previewUrls($round);

        if ($previews === []) {
            return ['status' => 'not_found', 'url' => null, 'compounds' => null];
        }

        $url = $previews[0];
        $compounds = $this->parser->parse($this->pdfText->extract($this->http->get($url)->body()));

        if ($compounds === null) {
            return ['status' => 'unreadable', 'url' => $url, 'compounds' => null];
        }

        $stored = $this->recorder->record($round, $compounds['hard'], $compounds['medium'], $compounds['soft'], TyreNominationSource::Fia, $url);

        return ['status' => $stored ? 'stored' : 'kept', 'url' => $url, 'compounds' => $compounds];
    }

    /**
     * The round's Pirelli preview PDFs, latest version first. The event page
     * is tried under each name the round may have at the FIA.
     *
     * @return list<string>
     */
    public function previewUrls(Round $round): array
    {
        $season = $this->seasonSegment($round->season->year);

        if ($season === null) {
            return [];
        }

        foreach ($this->eventNames($round) as $name) {
            $page = $this->http->get(config('fia.championship_path')."/season/{$season}/event/".rawurlencode($name))->body();
            preg_match_all('#href="(/system/files/decision-document/'.$round->season->year.'_[^"]*pirelli_preview[^"]*\.pdf)"#i', $page, $matches);

            if ($matches[1] !== []) {
                $urls = array_values(array_unique($matches[1]));
                usort($urls, fn (string $a, string $b) => $this->version($b) <=> $this->version($a));

                return array_map(fn (string $path) => rtrim(config('fia.base_url'), '/').$path, $urls);
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function eventNames(Round $round): array
    {
        $names = array_filter([$round->name, $round->jolpica_race_name]);
        $aliases = array_filter(array_map(fn (string $name) => config('fia.event_names')[$name] ?? null, $names));

        return array_values(array_unique([...$aliases, ...$names]));
    }

    private function seasonSegment(int $year): ?string
    {
        if (! isset($this->seasons[$year])) {
            $page = $this->http->get(config('fia.championship_path'))->body();
            preg_match_all('#season/(season-(\d{4})-\d+)#', $page, $matches, PREG_SET_ORDER);

            foreach ($matches as [, $segment, $matchYear]) {
                $this->seasons[(int) $matchYear] = $segment;
            }
        }

        return $this->seasons[$year] ?? null;
    }

    /**
     * "..._pirelli_preview_v3.pdf" is version 3; the first issue has no suffix.
     */
    private function version(string $path): int
    {
        return preg_match('/_v(\d+)\.pdf$/i', $path, $match) === 1 ? (int) $match[1] : 1;
    }
}
