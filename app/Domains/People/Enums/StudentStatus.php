<?php

namespace App\Domains\People\Enums;

enum StudentStatus: string
{
    case Applicant = 'applicant';
    case Active = 'active';
    case Transferred = 'transferred';
    case Graduated = 'graduated';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Applicant => __('Applicant'),
            self::Active => __('Active'),
            self::Transferred => __('Transferred'),
            self::Graduated => __('Graduated'),
            self::Withdrawn => __('Withdrawn'),
        };
    }

    /**
     * Students who can be placed in a class.
     */
    public function canEnroll(): bool
    {
        return in_array($this, [self::Applicant, self::Active], true);
    }

    /**
     * Students who have left the school.
     */
    public function hasLeft(): bool
    {
        return in_array($this, [self::Transferred, self::Graduated, self::Withdrawn], true);
    }
}
