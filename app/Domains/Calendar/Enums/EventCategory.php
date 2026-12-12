<?php

namespace App\Domains\Calendar\Enums;

enum EventCategory: string
{
    case Holiday = 'holiday';
    case Closure = 'closure';
    case Exams = 'exams';
    case Event = 'event';
    case Meeting = 'meeting';

    public function label(): string
    {
        return match ($this) {
            self::Holiday => __('Holiday'),
            self::Closure => __('School closed'),
            self::Exams => __('Exams'),
            self::Event => __('Event'),
            self::Meeting => __('Meeting'),
        };
    }

    /**
     * Days with no classes: attendance is not taken (Decision #75).
     */
    public function noClasses(): bool
    {
        return $this === self::Holiday || $this === self::Closure;
    }

    public function color(): string
    {
        return match ($this) {
            self::Holiday => 'green',
            self::Closure => 'red',
            self::Exams => 'amber',
            self::Event => 'indigo',
            self::Meeting => 'slate',
        };
    }
}
