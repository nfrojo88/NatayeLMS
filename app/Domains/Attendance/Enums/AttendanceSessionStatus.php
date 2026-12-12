<?php

namespace App\Domains\Attendance\Enums;

/**
 * draft → submitted → approved. Only drafts can be edited freely; after
 * submission every change is a logged correction.
 */
enum AttendanceSessionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Submitted => __('Submitted'),
            self::Approved => __('Approved'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Submitted => 'amber',
            self::Approved => 'green',
        };
    }
}
