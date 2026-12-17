<?php

namespace App\Enums;

/**
 * Published: live on the race page and Home. Rejected: the text failed the
 * check (twice), so the facts show. Skipped: a sensitive weekend, nothing
 * generated. Removed: taken down by hand; generation leaves it alone.
 */
enum HeadlineStatus: string
{
    case Published = 'published';
    case Rejected = 'rejected';
    case Skipped = 'skipped';
    case Removed = 'removed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function colour(): string
    {
        return match ($this) {
            self::Published => 'success',
            self::Rejected => 'danger',
            self::Skipped => 'warning',
            self::Removed => 'gray',
        };
    }
}
