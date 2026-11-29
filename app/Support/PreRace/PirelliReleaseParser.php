<?php

namespace App\Support\PreRace;

use Illuminate\Support\Str;

/**
 * Reads the dry compound nominations a Pirelli F1 release announces, per
 * race. A release often covers several races, and says it in many ways:
 *
 *     For the United States Grand Prix, the compounds will be C2 as Hard, C3 as Medium and C4 as Soft.
 *     ... the three softest options, C3, C4 and C5, while at the British Grand Prix the selection returns to the hardest trio, C1, C2 and C3.
 *     ... C3, C4 and C5 will be available in Las Vegas and Abu Dhabi, while the hardest selection (C1, C2 and C3) will be allocated for Qatar.
 *
 * A sentence (or the part of it before or after "while", "whereas" or ";")
 * yields a nomination when it announces a choice, names exactly three
 * C-numbers and names its races. When it names no race, the races named in
 * the nearest sentence before it are taken, if the title names them too;
 * else the race the release is tagged with, if it has exactly one. Anything
 * in doubt is skipped rather than guessed: a sentence about a past season,
 * two or four C-numbers, "both" with other than two races, a hard compound
 * stated out of order, or a race given two different nominations.
 */
class PirelliReleaseParser
{
    private const ChoiceWords = '/\b(?:select\w*|nominat\w*|chos\w+|choice\w*|will be used|will be available|allocated|feature\w*|able to run|trio|range|compounds will be)\b/i';

    /** A past season, not a comparison with it ("unchanged from last year" is about this one). */
    private const PastWords = '/\b(?:last (?:year|season),? when|last (?:year|season)\'s|previous (?:year|season)|was (?:nominated|chosen|used|selected|attempted)|were (?:nominated|chosen|used|selected)|in 20\d\d)\b/i';

    private const Positions = ['hard', 'medium', 'soft'];

    /** @var array<string, list<int>> Whole-word names, each to the rounds it names */
    private array $places = [];

    /** @var array<string, list<int>> Names used before "Grand Prix", each to its rounds */
    private array $raceNames = [];

    /**
     * @param  array<int, array{places: list<string>, race_names: list<string>}>  $rounds  Names per round ID, of the rounds the release may be about
     * @param  list<string>  $raceTags  The release's race categories, e.g. "2026 Qatar Grand Prix"
     * @return array{nominations: array<int, array{hard: int, medium: int, soft: int}>, skipped: list<string>}
     */
    public function parse(string $title, string $text, array $rounds, array $raceTags = []): array
    {
        $this->index($rounds);

        $titleRounds = $this->roundsNamedIn($title);
        $taggedRounds = array_values(array_unique(array_merge(...array_map(fn (string $tag) => $this->roundsNamedIn($tag), $raceTags ?: ['']))));
        $found = [];
        $conflicts = [];
        $skipped = [];
        $lastNamed = [];

        foreach ($this->sentences($text) as $sentence) {
            $named = $this->roundsNamedIn($sentence);
            $isChoice = preg_match(self::ChoiceWords, $sentence) === 1 && preg_match(self::PastWords, $sentence) !== 1;
            $assigned = false;

            foreach ($isChoice ? $this->clauses($sentence) : [] as $clause) {
                $compounds = $this->compounds($clause);

                if ($compounds === null) {
                    if (count($this->cNumbers($clause)) > 1) {
                        $skipped[] = "Not three compounds, or out of order: {$clause}";
                    }

                    continue;
                }

                $wantsTwo = preg_match('/\bboth\b/i', $clause) === 1;
                $races = $this->roundsNamedIn($clause);

                if ($races === []) {
                    $fromBefore = $lastNamed !== [] && array_diff($lastNamed, $titleRounds) === [] ? $lastNamed : [];
                    $races = match (true) {
                        count($fromBefore) === ($wantsTwo ? 2 : 1) => $fromBefore,
                        ! $wantsTwo && count($taggedRounds) === 1 => $taggedRounds,
                        default => [],
                    };
                } elseif ($wantsTwo && count($races) !== 2) {
                    $races = [];
                }

                if ($races === []) {
                    $skipped[] = "No race, or not clearly which: {$clause}";

                    continue;
                }

                foreach ($races as $roundId) {
                    if (isset($found[$roundId]) && $found[$roundId] !== $compounds) {
                        $conflicts[$roundId] = true;
                    }

                    $found[$roundId] = $compounds;
                }

                $assigned = true;
            }

            // A race whose nomination was just read is not carried to a later sentence.
            if ($assigned) {
                $lastNamed = [];
            } elseif ($named !== []) {
                $lastNamed = $named;
            }
        }

        foreach (array_keys($conflicts) as $roundId) {
            unset($found[$roundId]);
            $skipped[] = "Two different nominations for round {$roundId}";
        }

        return ['nominations' => $found, 'skipped' => $skipped];
    }

    /**
     * @param  array<int, array{places: list<string>, race_names: list<string>}>  $rounds
     */
    private function index(array $rounds): void
    {
        $this->places = [];
        $this->raceNames = [];

        foreach ($rounds as $roundId => $names) {
            foreach (array_unique(array_map(fn (string $name) => Str::ascii($name), $names['places'])) as $place) {
                $this->places[$place][] = $roundId;
            }

            foreach (array_unique(array_map(fn (string $name) => Str::ascii($name), $names['race_names'])) as $raceName) {
                $this->raceNames[$raceName][] = $roundId;
            }
        }
    }

    /**
     * The rounds a text names, leaving out any name that fits several rounds.
     *
     * @return list<int>
     */
    private function roundsNamedIn(string $text): array
    {
        $text = Str::ascii($text);
        $rounds = [];
        $saysGrandPrix = preg_match('/\bGrands? Prix\b/', $text) === 1;

        foreach ([$this->places, $saysGrandPrix ? $this->raceNames : []] as $names) {
            foreach ($names as $name => $roundIds) {
                if (count(array_unique($roundIds)) === 1 && preg_match('/(?<![\w-])'.preg_quote($name, '/').'(?![\w-])/', $text) === 1) {
                    $rounds[] = $roundIds[0];
                }
            }
        }

        return array_values(array_unique($rounds));
    }

    /**
     * @return list<string>
     */
    private function sentences(string $text): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? [] : preg_split('/(?<=[.!?])\s+(?=[A-Z0-9"“(])/u', $text);
    }

    /**
     * @return list<string>
     */
    private function clauses(string $sentence): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/;|,?\s+(?:while|whereas)\s+/i', $sentence))));
    }

    /**
     * @return list<int>
     */
    private function cNumbers(string $clause): array
    {
        preg_match_all('/(?<![\w-])C([1-6])(?![\w-])/', $clause, $matches);

        return array_values(array_unique(array_map('intval', $matches[1])));
    }

    /**
     * Exactly three C-numbers, hardest first; null when there are not three or
     * the clause pairs them with Hard, Medium and Soft in another order.
     *
     * @return array{hard: int, medium: int, soft: int}|null
     */
    private function compounds(string $clause): ?array
    {
        $numbers = $this->cNumbers($clause);

        if (count($numbers) !== 3) {
            return null;
        }

        sort($numbers);
        $compounds = array_combine(self::Positions, $numbers);

        preg_match_all('/(?<![\w-])C([1-6])\s+(?:will be used\s+)?(?:as|for)\s+(?:the\s+)?(hard|medium|soft)\b/i', $clause, $pairs, PREG_SET_ORDER);

        foreach ($pairs as [, $number, $position]) {
            if ($compounds[strtolower($position)] !== (int) $number) {
                return null;
            }
        }

        return $compounds;
    }
}
