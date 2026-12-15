<?php

namespace App\Enums;

/**
 * What a contact form message is about, as chosen in the Topic field.
 */
enum ContactTopic: string
{
    case DataCorrection = 'data-correction';
    case RightsOrConcerns = 'rights-or-concerns';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DataCorrection => 'Data correction',
            self::RightsOrConcerns => 'Rights or concerns',
            self::Other => 'Other',
        };
    }
}
