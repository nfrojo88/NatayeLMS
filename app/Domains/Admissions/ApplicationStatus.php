<?php

namespace App\Domains\Admissions;

/**
 * Where an admission application stands (Decision #119).
 */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Interview = 'interview';
    case Accepted = 'accepted';
    case Waitlisted = 'waitlisted';
    case Declined = 'declined';
    case Admitted = 'admitted';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => __('New'),
            self::Interview => __('Interview booked'),
            self::Accepted => __('Offered a place'),
            self::Waitlisted => __('Waiting list'),
            self::Declined => __('Not offered a place'),
            self::Admitted => __('Admitted'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'indigo',
            self::Interview, self::Waitlisted => 'amber',
            self::Accepted, self::Admitted => 'green',
            self::Declined => 'slate',
        };
    }

    /** Still waiting for the school to decide. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Submitted, self::Interview, self::Waitlisted], true);
    }
}
