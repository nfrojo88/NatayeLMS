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
            self::Inappropriate => __('Not suitable for students'),
            self::Inaccurate => __('Wrong or misleading'),
            self::Copyright => __('Copyright problem'),
            self::Other => __('Something else'),
        };
    }
}
