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
            self::All => 'Everyone in the school',
            self::Staff => 'Staff',
            self::Students => 'Students',
            self::Parents => 'Parents and guardians',
            self::Classes => 'Selected classes (students and their guardians)',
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
