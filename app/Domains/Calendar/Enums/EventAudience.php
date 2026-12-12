<?php

namespace App\Domains\Calendar\Enums;

enum EventAudience: string
{
    case Everyone = 'everyone';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Everyone => __('Everyone in the school'),
            self::Staff => __('Staff only'),
        };
    }
}
