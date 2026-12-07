<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum TaskUrgency: string
{
    case Overdue = 'overdue';
    case ThisWeek = 'this_week';
    case Later = 'later';

    /**
     * Overdue before today, this week up to seven days ahead, later after that.
     */
    public static function of(CarbonInterface $dueOn, CarbonInterface $today): self
    {
        return match (true) {
            $dueOn->lt($today->copy()->startOfDay()) => self::Overdue,
            $dueOn->lte($today->copy()->startOfDay()->addDays(7)) => self::ThisWeek,
            default => self::Later,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Overdue => 'Overdue',
            self::ThisWeek => 'Due this week',
            self::Later => 'Later',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Overdue => 'danger',
            self::ThisWeek => 'warning',
            self::Later => 'gray',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Overdue => 0,
            self::ThisWeek => 1,
            self::Later => 2,
        };
    }
}
