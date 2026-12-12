<?php

namespace App\Domains\Attendance\Enums;

enum AbsenceNoteStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for the school'),
            self::Approved => __('Accepted'),
            self::Declined => __('Not accepted'),
            self::Withdrawn => __('Withdrawn'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Approved => 'green',
            self::Declined => 'red',
            self::Withdrawn => 'slate',
        };
    }
}
