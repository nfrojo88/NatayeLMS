<?php

namespace App\Domains\Attendance\Enums;

enum AbsenceReason: string
{
    case Illness = 'illness';
    case Medical = 'medical';
    case Family = 'family';
    case Religious = 'religious';
    case Travel = 'travel';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Illness => __('Illness'),
            self::Medical => __('Medical appointment'),
            self::Family => __('Family matter'),
            self::Religious => __('Religious observance'),
            self::Travel => __('Travel'),
            self::Other => __('Other'),
        };
    }
}
