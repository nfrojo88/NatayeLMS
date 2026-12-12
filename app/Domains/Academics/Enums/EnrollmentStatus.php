<?php

namespace App\Domains\Academics\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Completed = 'completed';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Transferred => __('Transferred'),
            self::Completed => __('Completed'),
            self::Withdrawn => __('Withdrawn'),
        };
    }
}
