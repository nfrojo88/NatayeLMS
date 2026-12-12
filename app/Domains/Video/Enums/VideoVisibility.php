<?php

namespace App\Domains\Video\Enums;

enum VideoVisibility: string
{
    /** Only in the lessons it is added to (and to staff who manage videos). */
    case Private = 'private';
    /** In the school's video library for all students and staff. */
    case School = 'school';

    public function label(): string
    {
        return match ($this) {
            self::Private => __('Lessons only'),
            self::School => __('Whole school library'),
        };
    }
}
