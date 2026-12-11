<?php

namespace App\Domains\Academics\Enums;

enum AcademicYearStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Completed = 'completed';
    case Archived = 'archived';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Whether students can still be enrolled into this year.
     */
    public function acceptsEnrollment(): bool
    {
        return in_array($this, [self::Planned, self::Active], true);
    }
}
