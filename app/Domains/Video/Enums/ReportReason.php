<?php

namespace App\Domains\Video\Enums;

enum ReportReason: string
{
    case Inappropriate = 'inappropriate';
    case Inaccurate = 'inaccurate';
    case Copyright = 'copyright';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Inappropriate => 'Not suitable for students',
            self::Inaccurate => 'Wrong or misleading',
            self::Copyright => 'Copyright problem',
            self::Other => 'Something else',
        };
    }
}
