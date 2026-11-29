<?php

namespace App\Enums;

/**
 * Where a tyre nomination suggestion read from a Pirelli release stands.
 * Only a confirmed or corrected suggestion becomes a nomination.
 */
enum TyreSuggestionStatus: string
{
    /** Waiting for someone to confirm, correct or dismiss it. */
    case Pending = 'pending';

    /** The round already had this nomination. */
    case Matched = 'matched';

    /** The round already had a different nomination, which is kept. */
    case Differs = 'differs';

    case Confirmed = 'confirmed';

    case Corrected = 'corrected';

    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Matched => 'Matches the nomination',
            self::Differs => 'Differs from the nomination',
            self::Confirmed => 'Confirmed',
            self::Corrected => 'Corrected',
            self::Dismissed => 'Dismissed',
        };
    }

    /**
     * Whether it still needs a decision: shown on the Tyre nominations page.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Differs], true);
    }
}
