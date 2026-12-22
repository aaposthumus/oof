<?php

namespace Tests\Feature\Races;

use App\Models\Achievement;
use App\Models\AchievementAward;
use App\Models\Season;
use App\Support\Races\SeasonAwardDetail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What each season award type says in a stamp's earnings: the season and
 * its own detail, never a real driver's name.
 */
class SeasonAwardDetailTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null, array<string, mixed>|null, string}>
     */
    public static function awards(): array
    {
        return [
            'Most Collected' => ['most_collected', 'Usual Suspect ×5', null, '2025 · Usual Suspect ×5'],
            'OOFscore Champion' => ['oofscore_champion', '1970 points', null, '2025 · 1970 OOFscore points'],
            'Rarest Award, once' => ['rarest_award', 'Clipped Wings', ['rows' => [['count' => 1, 'achievement' => 'Clipped Wings']]], '2025 · Clipped Wings, earned only once all season'],
            'Rarest Award, twice' => ['rarest_award', 'Clipped Wings', ['rows' => [['count' => 2, 'achievement' => 'Clipped Wings']]], '2025 · Clipped Wings, earned 2 times all season'],
            'Slow Food leaves the driver out' => ['slow_food', '+2:09.9 · Hadjar, Canada sprint', null, '2025 · Canada sprint · 2:09.9 lost in one stop'],
            'Slow Food under a minute leaves the driver out' => ['slow_food', '+26.4 s · Bearman, Emilia Romagna', null, '2025 · Emilia Romagna · 26.4 s lost in one stop'],
            'Slow Food in another shape shows no detail' => ['slow_food', 'Bearman lost 26.4 s', null, '2025'],
            'Always the Bridesmaid' => ['always_the_bridesmaid', 'P9 · 91 points', null, '2025 · P9 in the championship with 91 points, no podium'],
            'Like a Metronome' => ['like_a_metronome', 'at the flag in all 22 Grands Prix', null, '2025 · Saw the flag in all 22 Grands Prix'],
            'Perfect Attendance' => ['perfect_attendance', 'points in all 21 Grands Prix', null, '2025 · Points in all 21 Grands Prix'],
            'Best in Show' => ['best_in_show', '12 races lapped', null, '2025 · Lapped in 12 Grands Prix'],
            'Frequent Flyer' => ['frequent_flyer', '18 deployments', null, '2025 · 18 Safety Car deployments'],
            'Creature of Habit' => ['creature_of_habit', '10 wins', null, '2025 · 10 wins'],
            'Usual Suspect' => ['usual_suspect', '6 penalties', null, '2025 · 6 penalties'],
            'a manual award without detail' => ['fastest_food', null, null, '2025'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $evidence
     */
    #[DataProvider('awards')]
    public function test_a_season_award_says_what_it_was_for(string $key, ?string $detail, ?array $evidence, string $expected): void
    {
        $award = new AchievementAward(['detail' => $detail, 'evidence' => $evidence]);
        $award->setRelation('achievement', new Achievement(['key' => $key]));
        $award->setRelation('season', new Season(['year' => 2025]));

        $this->assertSame($expected, SeasonAwardDetail::for($award));
    }

    public function test_season_awards_sort_newest_season_first_then_highest_count_then_name(): void
    {
        $award = function (int $year, string $detail): AchievementAward {
            $award = new AchievementAward(['detail' => $detail]);
            $award->setRelation('achievement', new Achievement(['key' => 'most_collected']));
            $award->setRelation('season', new Season(['year' => $year]));

            return $award;
        };

        $sorted = SeasonAwardDetail::sort(collect([
            $award(2025, 'Fine Dining ×4'),
            $award(2025, 'Table for One ×4'),
            $award(2026, 'Good Boy ×3'),
            $award(2025, 'Economy Class ×9'),
            $award(2025, 'Bumper Cars ×4'),
        ]));

        $this->assertSame(
            ['2026 · Good Boy ×3', '2025 · Economy Class ×9', '2025 · Bumper Cars ×4', '2025 · Fine Dining ×4', '2025 · Table for One ×4'],
            $sorted->map(fn (AchievementAward $award): string => SeasonAwardDetail::for($award))->all(),
        );
    }
}
