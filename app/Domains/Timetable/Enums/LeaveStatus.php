<?php

namespace App\Domains\Timetable\Enums;

enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for an answer'),
            self::Approved => __('Approved'),
            self::Declined => __('Declined'),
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
