<?php

namespace App\Enums;

/**
 * How the race page and the Races overview group a weekend's sessions:
 * practice (FP1 to FP3), qualifying, the sprint (sprint qualifying and the
 * sprint, on sprint weekends) and the race.
 */
enum WeekendGroup: string
{
    case Practice = 'practice';
    case Qualifying = 'qualifying';
    case Sprint = 'sprint';
    case Race = 'race';

    public static function of(SessionType $type): self
    {
        return match ($type) {
            SessionType::Practice1, SessionType::Practice2, SessionType::Practice3 => self::Practice,
            SessionType::Qualifying => self::Qualifying,
            SessionType::SprintQualifying, SessionType::Sprint => self::Sprint,
            SessionType::Race => self::Race,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Practice => 'Practice',
            self::Qualifying => 'Qualifying',
            self::Sprint => 'Sprint',
            self::Race => 'Race',
        };
    }

    /**
     * For the facts line: "3 in qualifying", "10 in the race".
     */
    public function inPhrase(): string
    {
        return match ($this) {
            self::Practice => 'in practice',
            self::Qualifying => 'in qualifying',
            self::Sprint => 'in the sprint',
            self::Race => 'in the race',
        };
    }

    /**
     * Where the group is shown on the race page: practice first, the race
     * last. The sprint sits before qualifying, as on a sprint weekend.
     */
    public function order(): int
    {
        return match ($this) {
            self::Practice => 0,
            self::Sprint => 1,
            self::Qualifying => 2,
            self::Race => 3,
        };
    }
}
