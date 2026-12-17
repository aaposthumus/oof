<?php

namespace App\Support\Headlines;

/**
 * The check a generated headline must pass before it is published. Every
 * driver nickname, team, stamp name, place and number in the text must be
 * in the facts; no real driver name, no capitalised word that is not in the
 * facts (a made-up name); within the length limits; no exclamation marks.
 * Returns the problems found, empty when it passes.
 */
class HeadlineCheck
{
    public const int HEADLINE_MAX_WORDS = 6;

    public const int INTRO_MAX_WORDS = 40;

    public const int INTRO_MAX_SENTENCES = 2;

    /**
     * Capitalised words that need no source in the facts.
     */
    private const array COMMON_WORDS = ['oof', 'oofscore', 'oofs', 'grand', 'prix', 'i'];

    private const array NUMBER_WORDS = [
        'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10,
        'eleven' => 11, 'twelve' => 12, 'thirteen' => 13, 'fourteen' => 14, 'fifteen' => 15, 'sixteen' => 16, 'seventeen' => 17,
        'eighteen' => 18, 'nineteen' => 19, 'twenty' => 20, 'thirty' => 30, 'forty' => 40, 'fifty' => 50, 'hundred' => 100,
        'twice' => 2, 'double' => 2, 'treble' => 3, 'triple' => 3, 'hat-trick' => 3,
    ];

    /**
     * @return list<string>
     */
    public function problems(string $headline, string $intro, HeadlineInput $input): array
    {
        $headline = trim($headline);
        $intro = trim($intro);
        $text = $headline."\n".$intro;
        $problems = [];

        if ($headline === '' || $intro === '') {
            return ['The headline or the intro is empty.'];
        }

        $headlineWords = count(HeadlineMentions::words($headline));
        if ($headlineWords > self::HEADLINE_MAX_WORDS) {
            $problems[] = "The headline has {$headlineWords} words, at most ".self::HEADLINE_MAX_WORDS.' allowed.';
        }

        $introWords = count(HeadlineMentions::words($intro));
        if ($introWords > self::INTRO_MAX_WORDS) {
            $problems[] = "The intro has {$introWords} words, at most ".self::INTRO_MAX_WORDS.' allowed.';
        }

        $sentences = count(preg_split('/(?<=[.?!])\s+(?=\S)/u', $intro, flags: PREG_SPLIT_NO_EMPTY));
        if ($sentences > self::INTRO_MAX_SENTENCES) {
            $problems[] = "The intro has {$sentences} sentences, at most ".self::INTRO_MAX_SENTENCES.' allowed.';
        }

        if (str_contains($text, '!')) {
            $problems[] = 'It uses an exclamation mark.';
        }

        foreach ($this->unknown($text, HeadlineMentions::nicknames(), $input->names) as $name) {
            $problems[] = "It names a driver who is not in the facts: {$name}.";
        }

        foreach ($this->unknown($text, HeadlineMentions::teams(), $input->names) as $name) {
            $problems[] = "It names a team that is not in the facts: {$name}.";
        }

        foreach ($this->unknown($text, HeadlineMentions::stamps(), $input->stamps) as $name) {
            $problems[] = "It names a stamp that is not in the facts: {$name}.";
        }

        foreach ($this->unknown($text, HeadlineMentions::places(), $input->places) as $name) {
            $problems[] = "It names a place that is not in the facts: {$name}.";
        }

        foreach (HeadlineMentions::found($text, HeadlineMentions::realNames()) as $name) {
            if (! $this->inFacts($name, $input)) {
                $problems[] = "It uses a real driver name: {$name}.";
            }
        }

        foreach ($this->numbers($text) as $number) {
            if (! in_array($number, $input->numbers(), true)) {
                $problems[] = "It uses a number that is not in the facts: {$number}.";
            }
        }

        foreach ($this->unknownCapitalisedWords($headline, $intro, $input) as $word) {
            $problems[] = "It uses a name that is not in the facts: {$word}.";
        }

        return array_values(array_unique($problems));
    }

    /**
     * Known names found in the text that are not among the allowed ones.
     *
     * @param  iterable<string>  $known
     * @param  iterable<string>  $allowed
     * @return list<string>
     */
    private function unknown(string $text, iterable $known, iterable $allowed): array
    {
        $allowed = collect($allowed)->map(fn (string $name): string => mb_strtolower($name))->all();

        return array_values(array_filter(
            HeadlineMentions::found($text, $known),
            fn (string $name): bool => ! in_array(mb_strtolower($name), $allowed, true)
                && ! collect($allowed)->contains(fn (string $allowedName): bool => HeadlineMentions::contains($allowedName, $name)),
        ));
    }

    private function inFacts(string $name, HeadlineInput $input): bool
    {
        $words = $input->words();

        return collect(HeadlineMentions::words($name))->every(fn (string $word): bool => isset($words[mb_strtolower($word)]));
    }

    /**
     * Numbers written as digits or as words.
     *
     * @return list<int>
     */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+/', $text, $digits);
        $numbers = array_map('intval', $digits[0]);

        foreach (HeadlineMentions::words($text) as $word) {
            $lower = mb_strtolower($word);

            if (isset(self::NUMBER_WORDS[$lower])) {
                $numbers[] = self::NUMBER_WORDS[$lower];
            }
        }

        return array_values(array_unique($numbers));
    }

    /**
     * Capitalised words, other than the first word of a sentence, that are
     * not in the facts: a name the facts do not have.
     *
     * @return list<string>
     */
    private function unknownCapitalisedWords(string $headline, string $intro, HeadlineInput $input): array
    {
        $words = $input->words();
        $unknown = [];

        foreach ([$headline, ...preg_split('/(?<=[.?!:;])\s+/u', $intro, flags: PREG_SPLIT_NO_EMPTY)] as $sentence) {
            foreach (array_slice(HeadlineMentions::words($sentence), 1) as $word) {
                $word = preg_replace("/['’]s$/u", '', $word);
                $lower = mb_strtolower($word);

                if (preg_match('/^\p{Lu}/u', $word) === 1 && ! isset($words[$lower]) && ! in_array($lower, self::COMMON_WORDS, true)) {
                    $unknown[] = $word;
                }
            }
        }

        return array_values(array_unique($unknown));
    }
}
