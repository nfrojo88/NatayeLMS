<?php

namespace App\Domains\StaffAttendance;

enum StaffAttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Leave = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::Present => __('Present'),
            self::Late => __('Late'),
            self::Absent => __('Absent'),
            self::Leave => __('On leave'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Present => 'green',
            self::Late => 'amber',
            self::Absent => 'red',
            self::Leave => 'indigo',
        };
    }

    /** Statuses the office can choose; leave comes from approved requests. */
    public static function choosable(): array
    {
        return [self::Present, self::Late, self::Absent];
    }
}
