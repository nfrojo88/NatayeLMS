<?php

namespace App\Domains\Academy\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Activated = 'activated';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for Nataye'),
            self::Activated => __('Activated'),
            self::Declined => __('Declined'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Activated => 'green',
            self::Declined => 'red',
        };
    }
}
