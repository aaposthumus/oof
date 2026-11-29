<?php

namespace Tests\Unit\PreRace;

use App\Support\PreRace\PirelliReleaseParser;
use PHPUnit\Framework\TestCase;

/**
 * The texts are written for these tests in the shapes Pirelli's releases use;
 * no release text is copied.
 */
class PirelliReleaseParserTest extends TestCase
{
    /**
     * Rounds 1 to 6 of a season, with the names the reader gives the parser.
     *
     * @return array<int, array{places: list<string>, race_names: list<string>}>
     */
    private function rounds(): array
    {
        return [
            1 => ['places' => ['Austin', 'United States'], 'race_names' => ['United States']],
            2 => ['places' => ['Mexico City', 'Mexico'], 'race_names' => ['Mexico City', 'Mexican']],
            3 => ['places' => ['São Paulo', 'Interlagos', 'Brazil'], 'race_names' => ['Brazilian', 'São Paulo']],
            4 => ['places' => ['Las Vegas'], 'race_names' => ['Las Vegas']],
            5 => ['places' => ['Lusail', 'Qatar'], 'race_names' => ['Qatar']],
            6 => ['places' => ['Abu Dhabi'], 'race_names' => ['Abu Dhabi']],
        ];
    }

    /**
     * @param  list<string>  $raceTags
     * @return array{nominations: array<int, array{hard: int, medium: int, soft: int}>, skipped: list<string>}
     */
    private function parse(string $title, string $text, array $raceTags = []): array
    {
        return (new PirelliReleaseParser)->parse($title, $text, $this->rounds(), $raceTags);
    }

    public function test_reads_one_nomination_per_race_named_with_it(): void
    {
        $result = $this->parse('Choices for three races', 'Pirelli told the teams its choices today. For the United States Grand Prix the compounds will be C2 as Hard, C3 as Medium and C4 as Soft. For the Mexico City Grand Prix and the São Paulo Grand Prix the softest trio has been selected: C3, C4 and C5.');

        $this->assertSame([1 => ['hard' => 2, 'medium' => 3, 'soft' => 4], 2 => ['hard' => 3, 'medium' => 4, 'soft' => 5], 3 => ['hard' => 3, 'medium' => 4, 'soft' => 5]], $result['nominations']);
    }

    public function test_splits_a_sentence_with_two_nominations_at_while(): void
    {
        $result = $this->parse('The final races', 'The softest trio (C3, C4 and C5) will be available in Las Vegas and Abu Dhabi, while the hardest selection (C1, C2 and C3) will be allocated for Qatar.');

        $this->assertSame([4 => [3, 4, 5], 6 => [3, 4, 5], 5 => [1, 2, 3]], array_map('array_values', $result['nominations']));
    }

    public function test_a_choice_unchanged_from_last_year_is_this_years(): void
    {
        $result = $this->parse('The final races', 'The choices are unchanged from last year: C3, C4 and C5 will be used in Las Vegas.');

        $this->assertSame([4], array_keys($result['nominations']));
    }

    public function test_a_nomination_without_a_race_takes_the_race_named_before_it_if_the_title_names_it(): void
    {
        $result = $this->parse('Choices for Las Vegas and Qatar', 'The Las Vegas street circuit is cold and smooth. Grip is low at night. The softest trio is therefore selected: C3 as the Hard, C4 as the Medium and C5 as the Soft. In Qatar the C1 will be used for the Hard, the C2 for the Medium and the C3 for the Soft.');

        $this->assertSame([4 => [3, 4, 5], 5 => [1, 2, 3]], array_map('array_values', $result['nominations']));
    }

    public function test_both_takes_the_two_races_named_before_it(): void
    {
        $result = $this->parse('Soft choices for Las Vegas and Abu Dhabi', 'The softest compounds go to Las Vegas and Abu Dhabi. At both circuits C3, C4 and C5 will be nominated as Hard, Medium and Soft respectively.');

        $this->assertSame([4, 6], array_keys($result['nominations']));
    }

    public function test_a_preview_of_one_race_takes_the_race_it_is_tagged_with(): void
    {
        $result = $this->parse('New asphalt and the softest trio', 'For this edition of the Grand Prix, Pirelli has selected C3 as Hard, C4 as Medium and C5 as Soft.', ['2026 Mexican Grand Prix']);

        $this->assertSame([2 => ['hard' => 3, 'medium' => 4, 'soft' => 5]], $result['nominations']);
    }

    public function test_skips_what_it_cannot_place_without_guessing(): void
    {
        $cases = [
            'both with one race' => ['Three races', 'For both Austin and the border event the trio chosen is C3, C4 and C5.'],
            'a race the title does not name' => ['Choices for Qatar', 'Las Vegas is cold. The softest trio is selected: C3, C4 and C5.'],
            'no race at all' => ['Choices', 'The softest trio is selected: C3, C4 and C5.'],
            'two race tags' => ['Choices', 'The softest trio is selected: C3, C4 and C5.', ['2026 Las Vegas Grand Prix', '2026 Qatar Grand Prix']],
        ];

        foreach ($cases as $case => $release) {
            $this->assertSame([], $this->parse($release[0], $release[1], $release[2] ?? [])['nominations'], $case);
        }
    }

    public function test_skips_past_seasons_and_anything_but_three_compounds_in_order(): void
    {
        $cases = [
            'a past season' => 'In Austin, the C1 was nominated as the Hard, with C2 and C3.',
            'last year, when' => 'Last year, when the range went up to C6, Austin had C4, C5 and C6.',
            'two compounds' => 'In Austin the C3 and C4 have been selected.',
            'four compounds' => 'In Austin C2, C3, C4 and C5 have been selected.',
            'hard stated out of order' => 'For the United States Grand Prix Pirelli selected C4 as Hard, C3 as Medium and C5 as Soft.',
            'session report' => 'In Austin Norris ran the C4 for 20 laps, while Leclerc chose the C3.',
        ];

        foreach ($cases as $case => $text) {
            $this->assertSame([], $this->parse('Austin', $text)['nominations'], $case);
        }
    }

    public function test_a_race_given_two_different_nominations_is_left_out(): void
    {
        $result = $this->parse('Choices', 'For Austin the trio selected is C2, C3 and C4. For Austin and Qatar the trio selected is C1, C2 and C3.');

        $this->assertSame([5], array_keys($result['nominations']));
        $this->assertContains('Two different nominations for round 1', $result['skipped']);
    }

    public function test_a_name_that_fits_two_rounds_names_neither(): void
    {
        $rounds = [1 => ['places' => ['Spain'], 'race_names' => ['Barcelona']], 2 => ['places' => ['Spain', 'Madrid'], 'race_names' => ['Spanish']]];

        $result = (new PirelliReleaseParser)->parse('Spain', 'In Spain the trio selected is C2, C3 and C4. The Spanish Grand Prix will feature C3, C4 and C5.', $rounds);

        $this->assertSame([2 => ['hard' => 3, 'medium' => 4, 'soft' => 5]], $result['nominations']);
    }
}
