<?php

namespace App\Domains\Timetable\Enums;

enum StaffAbsenceReason: string
{
    case Illness = 'illness';
    case Training = 'training';
    case Official = 'official';
    case Personal = 'personal';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Illness => __('Illness'),
            self::Training => __('Training'),
            self::Official => __('Official duty'),
            self::Personal => __('Personal leave'),
            self::Other => __('Other'),
        };
    }
}
