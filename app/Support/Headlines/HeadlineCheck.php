<?php

namespace App\Support\Headlines;

/**
 * The check a generated headline must pass before it is published. Every
 * driver nickname, stamp name, place and number in the text must be in the
 * facts; no real team name ever (only a pun name the facts give), no real
 * driver name, no capitalised word that is not in the facts (a made-up
 * name); within the length limits; no exclamation marks. Returns the
 * problems found, empty when it passes, worded so Claude can be given them
 * as they are when it tries again.
 *
 * The headline limit is in characters, spaces included, counted per
 * character ("São" is 3): what fits on two lines of the headline type
 * (Titan One, 28px, 335px wide) on a 375-pixel-wide phone, the same on
 * Home and the race page.
 */
class HeadlineCheck
{
    public const int HEADLINE_MAX_CHARACTERS = 30;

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
        $headline = self::straightApostrophes(trim($headline));
        $intro = self::straightApostrophes(trim($intro));
        $text = $headline."\n".$intro;
        $problems = [];

        if ($headline === '' || $intro === '') {
            return ['Your headline or your intro is empty.'];
        }

        $characters = mb_strlen($headline);
        if ($characters > self::HEADLINE_MAX_CHARACTERS) {
            $problems[] = "Your headline has {$characters} characters; the maximum is ".self::HEADLINE_MAX_CHARACTERS.'.';
        }

        $introWords = count(HeadlineMentions::words($intro));
        if ($introWords > self::INTRO_MAX_WORDS) {
            $problems[] = "Your intro has {$introWords} words; the maximum is ".self::INTRO_MAX_WORDS.'.';
        }

        $sentences = count(preg_split('/(?<=[.?!])\s+(?=\S)/u', $intro, flags: PREG_SPLIT_NO_EMPTY));
        if ($sentences > self::INTRO_MAX_SENTENCES) {
            $problems[] = "Your intro has {$sentences} sentences; the maximum is ".self::INTRO_MAX_SENTENCES.'.';
        }

        if (str_contains($text, '!')) {
            $problems[] = 'Your text has an exclamation mark; use none.';
        }

        foreach ($this->unknown($text, HeadlineMentions::nicknames(), $input->names) as $name) {
            $problems[] = "Your text names a driver who is not in the facts: {$name}.";
        }

        $withoutAllowedNames = HeadlineMentions::without($text, [...$input->names, ...array_values($input->stamps), ...$input->places]);
        $teams = array_values(array_filter(
            HeadlineMentions::foundAsNames($withoutAllowedNames, HeadlineMentions::teams()),
            fn (string $name): bool => ! $this->inFacts($name, $input),
        ));
        foreach ($teams as $name) {
            $problems[] = "Your text names a team: {$name}. Never name a team; tell a team stamp through its drivers' nicknames.";
        }

        foreach ($this->unknown($text, HeadlineMentions::stamps(), $input->stamps, asNames: true) as $name) {
            $problems[] = "Your text names a stamp that is not in the facts: {$name}.";
        }

        foreach ($this->unknown($text, HeadlineMentions::places(), $input->places) as $name) {
            $problems[] = "Your text names a place that is not in the facts: {$name}.";
        }

        $realNames = array_values(array_filter(
            HeadlineMentions::foundAsNames($withoutAllowedNames, HeadlineMentions::realNames()),
            fn (string $name): bool => ! $this->inFacts($name, $input),
        ));
        foreach ($realNames as $name) {
            $problems[] = "Your text uses a real driver name: {$name}. Use nicknames only.";
        }

        foreach ($this->numbers($text) as $number) {
            if (! in_array($number, $input->numbers(), true)) {
                $problems[] = "Your text uses a number that is not in the facts: {$number}.";
            }
        }

        $flaggedWords = collect([...$teams, ...$realNames])->flatMap(fn (string $name): array => HeadlineMentions::words(mb_strtolower($name)))->all();
        foreach ($this->unknownCapitalisedWords($headline, $intro, $input) as $word) {
            if (! in_array(mb_strtolower($word), $flaggedWords, true)) {
                $problems[] = "Your text uses a name that is not in the facts: {$word}.";
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * Known names found in the text that are not among the allowed ones;
     * with $asNames only those written with a capital, so the stamp Took the
     * Lead is not "took the lead".
     *
     * @param  iterable<string>  $known
     * @param  iterable<string>  $allowed
     * @return list<string>
     */
    private function unknown(string $text, iterable $known, iterable $allowed, bool $asNames = false): array
    {
        $allowed = collect($allowed)->map(fn (string $name): string => mb_strtolower(self::straightApostrophes($name)))->all();
        $known = collect($known)->map(fn (string $name): string => self::straightApostrophes($name))->all();

        return array_values(array_filter(
            $asNames ? HeadlineMentions::foundAsNames($text, $known) : HeadlineMentions::found($text, $known),
            fn (string $name): bool => ! in_array(mb_strtolower($name), $allowed, true)
                && ! collect($allowed)->contains(fn (string $allowedName): bool => HeadlineMentions::contains($allowedName, $name)),
        ));
    }

    /**
     * Curly apostrophes as straight ones, so "Fool’s Gold" is the stamp
     * Fool's Gold.
     */
    private static function straightApostrophes(string $text): string
    {
        return str_replace(['’', '‘'], "'", $text);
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
                $lower = mb_strtolower($word);
                $bare = preg_replace("/'s$/u", '', $lower);

                if (preg_match('/^\p{Lu}/u', $word) === 1 && ! isset($words[$lower]) && ! isset($words[$bare]) && ! in_array($bare, self::COMMON_WORDS, true)) {
                    $unknown[] = preg_replace("/'s$/u", '', $word);
                }
            }
        }

        return array_values(array_unique($unknown));
    }
}
