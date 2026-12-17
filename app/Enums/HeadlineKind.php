<?php

namespace App\Enums;

/**
 * The two headlines of a race: the preview (from the Wednesday before the
 * round until the race has ended) and the outcome (after it).
 */
enum HeadlineKind: string
{
    case Preview = 'preview';
    case Outcome = 'outcome';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
