<?php

namespace App\Domains\Communication\Enums;

enum AnnouncementAudience: string
{
    case All = 'all';
    case Staff = 'staff';
    case Students = 'students';
    case Parents = 'parents';
    case Classes = 'class';

    public function label(): string
    {
        return match ($this) {
            self::All => __('Everyone in the school'),
            self::Staff => __('Staff'),
            self::Students => __('Students'),
            self::Parents => __('Parents and guardians'),
            self::Classes => __('Selected classes (students and their guardians)'),
        };
    }

    /**
     * Audiences that need the school-wide announcement permission.
     *
     * @return list<self>
     */
    public static function schoolWide(): array
    {
        return [self::All, self::Staff, self::Students, self::Parents];
    }
}
